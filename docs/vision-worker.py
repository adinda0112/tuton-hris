"""Run only locally generated fixtures. No network listener or caller-provided captures."""
import json
import subprocess
import sys
import tempfile
from pathlib import Path

docs = Path(__file__).resolve().parent
models = Path(sys.argv[1])
with tempfile.TemporaryDirectory(prefix="tuton-vision-") as directory:
    fixtures = Path(directory)
    subprocess.run(
        [sys.executable, str(docs / "face-poc-fixtures.py"), str(fixtures)],
        stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, check=True, timeout=4,
    )
    subprocess.run(
        [sys.executable, str(docs / "face-poc.py"), str(models / "yunet.onnx"),
         str(models / "sface.onnx"), str(fixtures / "reference.png"),
         str(fixtures / "same.png"), str(fixtures / "different.png")],
        stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, check=True, timeout=6,
    )
print(json.dumps({"version": 1, "status": "fixture-complete"}))
