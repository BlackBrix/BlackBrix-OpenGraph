#!/usr/bin/env python3
"""Build a reproducible Joomla installer from the explicit source-file allowlist."""

from datetime import date
from pathlib import Path
import re
import sys
import xml.etree.ElementTree as ET
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parent
PLUGIN = ROOT / "plugin"
MANIFEST = PLUGIN / "opengraph.xml"

# Installer payload: no repository metadata, fixtures, private plans or build tooling.
FILES = (
    "opengraph.xml",
    "services/provider.php",
    "src/Extension/OpenGraph.php",
    "src/Service/ImageTags.php",
    "language/de-DE/plg_system_opengraph.ini",
    "language/de-DE/plg_system_opengraph.sys.ini",
    "language/en-GB/plg_system_opengraph.ini",
    "language/en-GB/plg_system_opengraph.sys.ini",
    "LICENSE",
)


def main() -> int:
    try:
        manifest_bytes = MANIFEST.read_bytes()
        manifest_root = ET.fromstring(manifest_bytes)
    except (OSError, ET.ParseError) as exc:
        raise ValueError(f"Invalid Joomla manifest: {exc}") from exc
    version = manifest_root.findtext("version", "").strip()
    if not re.fullmatch(r"\d+\.\d+\.\d+(?:-(?:alpha|beta|rc)[0-9]+)?", version):
        raise ValueError(f"Unsupported manifest version: {version!r}")

    # A rebuild must preserve the version date, even on a different day.
    dates = manifest_root.findall("creationDate")
    if len(dates) != 1 or len(dates[0]):
        raise ValueError("Expected exactly one plain-text <creationDate> in the manifest")
    value = dates[0].text or ""
    if not re.fullmatch(r"[0-9]{4}-[0-9]{2}-[0-9]{2}", value):
        raise ValueError("Expected <creationDate> in YYYY-MM-DD format")
    try:
        date.fromisoformat(value)
    except ValueError as exc:
        raise ValueError(f"Invalid calendar date in <creationDate>: {value}") from exc

    payload = {}
    for relative in FILES:
        path = (ROOT if relative == "LICENSE" else PLUGIN) / relative
        if path.is_symlink() or not path.is_file():
            raise ValueError(f"Missing or unsafe installer file: {relative}")
        data = manifest_bytes if path == MANIFEST else path.read_bytes()
        if relative in {"LICENSE", "opengraph.xml"} and not data:
            raise ValueError(f"Empty required installer file: {relative}")
        payload[relative] = data

    # Verify the manifest file inventory matches the explicit build whitelist.
    declared = set()
    for item in manifest_root.findall("./files/*"):
        if item.tag == "filename":
            declared.add((item.text or "").strip())
        elif item.tag == "folder":
            folder = (item.text or "").strip()
            members = {f for f in FILES if f.startswith(folder + "/")}
            if not members:
                raise ValueError(f"Folder not in the installer file list: {folder}")
            declared.update(members)
        else:
            raise ValueError(f"Unrecognized manifest file entry: {item.tag}")
    if declared != set(FILES) - {"opengraph.xml"}:
        raise ValueError("Manifest and build allowlist do not agree")

    dest = ROOT / "dist" / f"plg_system_opengraph-{version}.zip"
    dest.parent.mkdir(parents=True, exist_ok=True)
    with ZipFile(dest, "w", compression=ZIP_DEFLATED, compresslevel=9) as archive:
        for name in sorted(payload):
            info = ZipInfo(name, date_time=(2020, 1, 1, 0, 0, 0))
            info.create_system = 3
            info.external_attr = (0o100644 << 16)
            info.compress_type = ZIP_DEFLATED
            archive.writestr(info, payload[name], compress_type=ZIP_DEFLATED, compresslevel=9)
    print(f"Created {dest}")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (ValueError, OSError) as exc:
        print(f"Build failed: {exc}", file=sys.stderr)
        sys.exit(1)
