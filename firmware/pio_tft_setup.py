"""Make display pin changes invalidate cached TFT_eSPI objects as well as main."""
from pathlib import Path
import re

Import("env")

root = Path(env.subst("$PROJECT_DIR"))
config = root / "config.local.h"
if not config.exists():
    config = root / "config.example.h"
source = config.read_text(encoding="utf-8-sig")
pins = {
    "TFT_CS": "AQUATRACK_TFT_CS",
    "TFT_DC": "AQUATRACK_TFT_DC",
    "TFT_RST": "AQUATRACK_TFT_RST",
    "TFT_MOSI": "AQUATRACK_TFT_MOSI",
    "TFT_SCLK": "AQUATRACK_TFT_SCK",
}
definitions = []
for target, setting in pins.items():
    match = re.search(r"^\s*#define\s+" + setting + r"\s+(-?\d+)\b", source, re.M)
    if not match:
        raise ValueError(f"{setting} must be an integer GPIO in {config.name}")
    definitions.append((target, int(match.group(1))))
env.Append(CPPDEFINES=definitions)
