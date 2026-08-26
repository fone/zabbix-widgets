#!/usr/bin/env python3
"""Build deterministic release archives for every widget module."""

from __future__ import annotations

import hashlib
import json
from pathlib import Path
import re
import shutil
import zipfile

ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "dist"
TESTED_ZABBIX = "7.4.13"
MODULES = [
    (ROOT / "modules/status-banner/status_banner", "status_banner"),
    (ROOT / "modules/status-box/status_box", "status_box"),
    (ROOT / "modules/technitium-box/technitium_box", "technitium_box"),
    (ROOT / "modules/problem-box/problem_box", "problem_box"),
]
PRIVATE_PATTERNS = (
    re.compile(r"\b(?:10\.\d{1,3}\.\d{1,3}\.\d{1,3}|192\.168\.\d{1,3}\.\d{1,3}|172\.(?:1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3})\b"),
    re.compile(r"\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b", re.IGNORECASE),
    re.compile(r"\bBearer\s+[A-Za-z0-9._-]{12,}\b", re.IGNORECASE),
)
TEXT_SUFFIXES = {
    ".php", ".js", ".css", ".json", ".md", ".yaml", ".yml",
    ".ps1", ".py", ".sh", ".txt",
}


def digest(path: Path) -> str:
    return hashlib.sha256(path.read_bytes()).hexdigest()


def assert_public_text(path: Path) -> None:
    text = path.read_text(errors="ignore")
    if any(pattern.search(text) for pattern in PRIVATE_PATTERNS):
        raise ValueError(f"Private environment reference found in {path}")


def assert_repository_public_text() -> None:
    """Scan every public text artifact, not only packaged widget files."""
    for path in ROOT.rglob("*"):
        if not path.is_file() or path.suffix.lower() not in TEXT_SUFFIXES:
            continue
        if any(part in {".git", "dist", "__pycache__"} for part in path.parts):
            continue
        assert_public_text(path)


def build_module(module_dir: Path, module_id: str) -> dict[str, object]:
    manifest = json.loads((module_dir / "manifest.json").read_text())
    if manifest["id"] != module_id:
        raise ValueError(f"Manifest ID mismatch in {module_dir}")
    if manifest["author"] != "Adam Potter":
        raise ValueError(f"Unexpected author in {module_dir}")

    for path in module_dir.rglob("*"):
        if path.is_symlink():
            raise ValueError(f"Symlinks are not allowed in release archives: {path}")
        if path.is_file() and path.suffix.lower() in TEXT_SUFFIXES:
            assert_public_text(path)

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

    return {
        "type": "widget",
        "module": module_id,
        "version": version,
        "archive": str(archive.relative_to(ROOT)),
        "sha256": digest(archive),
        "files": len(files),
    }


def build_template() -> dict[str, object]:
    source = ROOT / "templates/technitium-dns/technitium_dns_zabbix_7.4.yaml"
    assert_public_text(source)
    target = DIST / source.name
    shutil.copyfile(source, target)
    return {
        "type": "template",
        "name": "technitium_dns",
        "version": "7.4",
        "archive": str(target.relative_to(ROOT)),
        "sha256": digest(target),
        "files": 1,
    }


def build_windows_installer() -> dict[str, object]:
    source = ROOT / "agent-installers/windows/install-zabbix-agent2.ps1"
    assert_public_text(source)
    text = source.read_text()
    version_match = re.search(r"(?m)^\s*Version:\s*(\d+\.\d+\.\d+)\s*$", text)
    if version_match is None:
        raise ValueError(f"Installer version is missing from {source}")

    version = version_match.group(1)
    target = DIST / f"install-zabbix-agent2-v{version}.ps1"
    shutil.copyfile(source, target)
    return {
        "type": "installer",
        "name": "windows_zabbix_agent2",
        "version": version,
        "archive": str(target.relative_to(ROOT)),
        "sha256": digest(target),
        "files": 1,
    }


def main() -> None:
    assert_repository_public_text()
    if DIST.exists():
        shutil.rmtree(DIST)
    DIST.mkdir(parents=True)
    results = [build_module(module_dir, module_id) for module_dir, module_id in MODULES]
    results.append(build_template())
    results.append(build_windows_installer())
    (DIST / "checksums.json").write_text(json.dumps(results, indent=2) + "\n")
    for result in results:
        print(f"{result['archive']}  sha256={result['sha256']}")


if __name__ == "__main__":
    main()
