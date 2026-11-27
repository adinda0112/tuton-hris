"""Generate original geometric faces for a detector smoke test. No source images."""
import sys
from pathlib import Path

import cv2 as cv
import numpy as np

out = Path(sys.argv[1])
out.mkdir(parents=True, exist_ok=True)
for name, variant, tilt in [('reference', 0, 0), ('same', 0, 7), ('different', 1, -3)]:
    frame = np.full((384, 384, 3), (185, 174, 152), np.uint8)
    cv.ellipse(frame, (192, 350), (140, 55), 0, 0, 360, (100, 75, 49), -1, cv.LINE_AA)
    cv.ellipse(frame, (192, 181), (83 - 9 * variant, 109), 0, 0, 360, (122, 173, 220), -1, cv.LINE_AA)
    cv.ellipse(frame, (192, 121), (84 - 9 * variant, 51), 0, 180, 360, (44, 43, 53), -1, cv.LINE_AA)
    for x in (157 - 5 * variant, 227 + 5 * variant):
        cv.ellipse(frame, (x, 158), (21, 4), 0, 0, 360, (66, 60, 68), -1, cv.LINE_AA)
        cv.ellipse(frame, (x, 176), (17, 9), 0, 0, 360, (235, 234, 230), -1, cv.LINE_AA)
        cv.circle(frame, (x, 176), 7, (55, 65, 68), -1, cv.LINE_AA)
        cv.circle(frame, (x, 176), 3, (20, 20, 20), -1, cv.LINE_AA)
    cv.line(frame, (190, 180), (181 - 5 * variant, 218), (97, 139, 190), 4, cv.LINE_AA)
    cv.ellipse(frame, (192, 217), (13, 5), 0, 0, 180, (85, 111, 160), 3, cv.LINE_AA)
    cv.ellipse(frame, (192, 245), (28 - 7 * variant, 7), 0, 0, 360, (104, 96, 164), -1, cv.LINE_AA)
    rotation = cv.getRotationMatrix2D((192, 192), tilt, 1)
    frame = cv.warpAffine(frame, rotation, (384, 384), borderMode=cv.BORDER_REPLICATE)
    if not cv.imwrite(str(out / (name + '.png')), frame):
        raise SystemExit('Fixture write failed')
