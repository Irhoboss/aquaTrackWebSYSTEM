<?php

namespace App\Http\Controllers;

use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Http\Request;

// Customer messages ay napupunta sa support inbox ng admin/staff na may chat access.
class SupportChatController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('support.chat'), 403);

        $role = $request->user()->role;
        $isCustomer = $role === 'customer';
        $isDriver = $role === 'driver';
        $isAdmin = in_array($role, ['admin', 'owner'], true);
        $isDirectChat = $request->boolean('dm');
        $isDirectInbox = !$isDirectChat && (($isCustomer && $request->boolean('direct')) || (!$isCustomer && ($isDriver || $request->boolean('direct'))));
        $isSelfChat = !$isDirectChat && !$isDirectInbox && ($isCustomer || (!$isAdmin && $request->boolean('contact_support')));
        $customers = collect();
        $customer = null;

        if ($isDirectChat || $isDirectInbox) {
            $customers = $this->directContacts($request->user());
            $customer = $isDirectChat ? $customers->firstWhere('id', (int) $request->query('contact')) : null;
            if ($isDirectChat && !$customer) {
                return redirect()->route('support-chat.index', ['direct' => 1]);
            }
        } elseif (!$isCustomer && !$isSelfChat) {
            $customers = User::query()->where('is_active', true)
                ->when($isAdmin, fn ($query) => $query->whereIn('role', ['customer', 'staff', 'driver', 'manager']), fn ($query) => $query->where('role', 'customer'))
                ->orderBy('name')->get();
            $customer = $isAdmin
                ? $customers->firstWhere('id', (int) $request->query('contact'))
                : $customers->firstWhere('id', (int) $request->query('customer'));
        }

        if ($isSelfChat) $customer = $request->user();
        $messages = $customer ? $this->conversation($request->user(), $customer, $isDirectChat) : collect();

        if ($isCustomer && $request->boolean('widget') && !$isDirectChat && !$isDirectInbox) {
            return view('support-chat.widget', compact('customer', 'messages'));
        }

        return view('support-chat.index', compact('customers', 'customer', 'messages', 'isCustomer', 'isDriver', 'isAdmin', 'isSelfChat', 'isDirectChat', 'isDirectInbox'));
    }

    public function updates(Request $request)
    {
        abort_unless($request->user()->can('support.chat'), 403);
        $isDirectChat = $request->boolean('dm');
        $customer = $isDirectChat ? $this->directContact($request) : $this->customerFor($request);
        $after = max(0, (int) $request->query('after', 0));
        $messages = $this->conversation($request->user(), $customer, $isDirectChat, $after);

        return response()->json($messages->map(fn (SupportMessage $message) => $this->payload($message))->values());
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->can('support.chat'), 403);
        $isDirectChat = $request->boolean('dm');
        $customer = $isDirectChat ? $this->directContact($request) : $this->customerFor($request);
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        SupportMessage::create([
            'user_id' => $customer->id,
            'sender_id' => $request->user()->id,
            'body' => trim($data['body']),
            'is_staff_reply' => $request->user()->role !== 'customer',
            'is_direct' => $isDirectChat,
        ]);

        if ($isDirectChat) {
            $destination = ['dm' => 1, 'direct' => 1, 'contact' => $customer->id];
        } elseif (in_array($request->user()->role, ['customer', 'driver'], true)) {
            $destination = $request->boolean('widget') ? ['widget' => 1] : [];
        } else {
            $destination = in_array($request->user()->role, ['admin', 'owner'], true)
                ? ['contact' => $customer->id]
                : ($request->boolean('contact_support') ? ['contact_support' => 1] : ['customer' => $customer->id]);
        }

        return redirect()->route('support-chat.index', $destination);
    }

    private function directContacts(User $user)
    {
        $roles = match ($user->role) {
            'customer' => ['admin', 'owner', 'manager', 'staff', 'driver'],
            'driver' => ['staff', 'manager', 'admin', 'owner'],
            'staff', 'manager' => ['driver', 'admin', 'owner'],
            'admin', 'owner' => ['customer', 'staff', 'manager', 'driver', 'admin', 'owner'],
            default => [],
        };

        $query = User::query()->where('is_active', true);
        if (in_array($user->role, ['driver', 'staff', 'manager'], true)) {
            $customerIds = SupportMessage::query()
                ->where('is_direct', true)
                ->where(fn ($messages) => $messages->where('user_id', $user->id)->orWhere('sender_id', $user->id))
                ->get(['user_id', 'sender_id'])
                ->flatMap(fn (SupportMessage $message) => [$message->user_id, $message->sender_id])
                ->reject(fn (int $id) => $id === $user->id)
                ->unique()
                ->values();
            $query->where(fn ($contacts) => $contacts->whereIn('role', $roles)
                ->orWhere(fn ($customers) => $customers->where('role', 'customer')->whereIn('id', $customerIds)));
        } else {
            $query->whereIn('role', $roles);
        }

        return $query->whereKeyNot($user->id)->orderBy('name')->get();
    }

    private function directContact(Request $request): User
    {
        return $this->directContacts($request->user())->firstWhere('id', $request->integer('contact'))
            ?? abort(404);
    }

    private function conversation(User $user, User $contact, bool $direct, int $after = 0)
    {
        $query = SupportMessage::with('sender:id,name,role');
        if ($direct) {
            $query->where('is_direct', true)->where(fn ($messages) => $messages
                ->where(fn ($pair) => $pair->where('user_id', $user->id)->where('sender_id', $contact->id))
                ->orWhere(fn ($pair) => $pair->where('user_id', $contact->id)->where('sender_id', $user->id)));
        } else {
            $query->where('is_direct', false)->where('user_id', $contact->id);
        }

        return $query->where('id', '>', $after)->orderByDesc('id')->limit(100)->get()->reverse()->values();
    }

    private function customerFor(Request $request): User
    {
        $role = $request->user()->role;
        if (in_array($role, ['customer', 'driver'], true)) return $request->user();

        if (in_array($role, ['admin', 'owner'], true)) {
            return User::query()->where('is_active', true)->whereIn('role', ['customer', 'staff', 'driver', 'manager'])
                ->findOrFail($request->integer('contact'));
        }

        if ($request->boolean('contact_support')) return $request->user();

        return User::query()->where('role', 'customer')->where('is_active', true)
            ->findOrFail($request->integer('customer'));
    }

    private function payload(SupportMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender' => $message->sender?->name ?? 'AquaTrack',
            'body' => $message->body,
            'mine' => $message->sender_id === auth()->id(),
            'time' => $message->created_at->format('M j, g:i a'),
        ];
    }
}
