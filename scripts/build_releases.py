#!/usr/bin/env python3
"""Build deterministic release archives for every widget module."""

from __future__ import annotations

import hashlib
import json
from pathlib import Path
import shutil
import zipfile

ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "dist"
TESTED_ZABBIX = "7.4.13"
MODULES = [
    (ROOT / "modules/status-banner/status_banner", "status_banner"),
    (ROOT / "modules/status-box/status_box", "status_box"),
]


def build(module_dir: Path, module_id: str) -> dict[str, object]:
    manifest = json.loads((module_dir / "manifest.json").read_text())
    if manifest["id"] != module_id:
        raise ValueError(f"Manifest ID mismatch in {module_dir}")
    if manifest["author"] != "Adam Potter":
        raise ValueError(f"Unexpected author in {module_dir}")

    for path in module_dir.rglob("*"):
        if path.is_symlink():
            raise ValueError(f"Symlinks are not allowed in release archives: {path}")
        if path.is_file() and path.suffix.lower() in {".php", ".js", ".css", ".json", ".md"}:
            if "tempstop" in path.read_text(errors="ignore").lower():
                raise ValueError(f"Environment-specific reference found in {path}")

    version = manifest["version"]
    archive = DIST / f"{module_id}-v{version}-zabbix-{TESTED_ZABBIX}.zip"
    files = sorted(path for path in module_dir.rglob("*") if path.is_file())

    with zipfile.ZipFile(archive, "w", zipfile.ZIP_DEFLATED) as output:
        for path in files:
            relative = Path(module_id) / path.relative_to(module_dir)
            info = zipfile.ZipInfo(relative.as_posix(), date_time=(2026, 1, 1, 0, 0, 0))
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = 0o100644 << 16
            output.writestr(info, path.read_bytes())

    with zipfile.ZipFile(archive) as check:
        if check.testzip() is not None:
            raise ValueError(f"Archive integrity failure: {archive}")
        roots = {name.split("/", 1)[0] for name in check.namelist()}
        if roots != {module_id}:
            raise ValueError(f"Unsafe archive root in {archive}: {roots}")

    digest = hashlib.sha256(archive.read_bytes()).hexdigest()
    return {
        "module": module_id,
        "version": version,
        "archive": str(archive.relative_to(ROOT)),
        "sha256": digest,
        "files": len(files),
    }


def main() -> None:
    if DIST.exists():
        shutil.rmtree(DIST)
    DIST.mkdir(parents=True)
    results = [build(module_dir, module_id) for module_dir, module_id in MODULES]
    (DIST / "checksums.json").write_text(json.dumps(results, indent=2) + "\n")
    for result in results:
        print(f"{result['archive']}  sha256={result['sha256']}")


if __name__ == "__main__":
    main()
