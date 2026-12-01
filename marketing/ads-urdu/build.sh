#!/bin/bash
# Mux rendered frames + soundtrack into the final MP4s.
cd "$(dirname "$0")"
names=([1]=Collection [2]=TryOn [3]=Prescription)
for a in 1 2 3; do
  for fmt in 169:16x9 916:9x16; do
    d=${fmt%%:*}; label=${fmt##*:}
    ffmpeg -y -loglevel error -framerate 30 -i out/ad${a}_${d}/%04d.jpg -i out/soundtrack_ad${a}.wav \
      -c:v libx264 -preset slow -crf 24 -pix_fmt yuv420p -c:a aac -b:a 192k -shortest -movflags +faststart \
      OpticValley_Ad${a}_${names[$a]}_${label}.mp4
  done
done
ls -lh *.mp4
