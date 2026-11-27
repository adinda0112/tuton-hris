"""Offline CPU smoke test. Use only renders you created or fixtures licensed for this test."""
import argparse
import hashlib
import time
from pathlib import Path

import cv2 as cv

parser = argparse.ArgumentParser(description=__doc__)
for flag in ('yunet', 'sface', 'reference', 'same', 'different'):
    parser.add_argument(flag, type=Path)
args = parser.parse_args()

for path, expected in (
    (args.yunet, '8f2383e4dd3cfbb4553ea8718107fc0423210dc964f9f4280604804ed2552fa4'),
    (args.sface, '0ba9fbfa01b5270c96627c4ef784da859931e02f04419c829e83484087c34e79'),
):
    if hashlib.sha256(path.read_bytes()).hexdigest() != expected:
        raise SystemExit('Model checksum mismatch: ' + path.name)

cv.setNumThreads(1)
start = time.perf_counter()
detector = cv.FaceDetectorYN.create(str(args.yunet), '', (320, 320))
recognizer = cv.FaceRecognizerSF.create(str(args.sface), '')
print(f'CPU initialization: {(time.perf_counter() - start)*1000:.1f} ms')

def feature(path):
    start = time.perf_counter()
    frame = cv.imread(str(path))
    if frame is None:
        raise SystemExit('Unreadable fixture: ' + path.name)
    detector.setInputSize((frame.shape[1], frame.shape[0]))
    _, faces = detector.detect(frame)
    if faces is None or len(faces) != 1:
        raise SystemExit('Fixture must contain exactly one detected face: ' + path.name)
    embedding = recognizer.feature(recognizer.alignCrop(frame, faces[0])).copy()
    print(f'{path.name}: {(time.perf_counter() - start)*1000:.1f} ms')
    return embedding

reference = feature(args.reference)
for label, path in [('same', args.same), ('different', args.different)]:
    score = recognizer.match(reference, feature(path), cv.FaceRecognizerSF_FR_COSINE)
    print(f'{label} cosine: {score:.6f}')
print('Exploratory scores only. No threshold, liveness decision, or attendance integration.')
