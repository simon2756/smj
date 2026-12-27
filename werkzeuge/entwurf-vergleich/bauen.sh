#!/bin/sh
# Baut smj-vergleich.zip mit zwei Fassungen aus der Git-Historie.
# Aufruf: bauen.sh <commit-entwurf-a> <commit-entwurf-b> <zielordner>
set -eu
a=$1; b=$2; ziel=$3
hier=$(cd "$(dirname "$0")" && pwd); repo=$(git -C "$hier" rev-parse --show-toplevel)
tmp=$(mktemp -d); p="$tmp/smj-vergleich"; mkdir -p "$p/themes"
cp "$hier/smj-vergleich.php" "$p/"
for f in a b; do
	if [ "$f" = a ]; then c=$a; else c=$b; fi
	mkdir "$tmp/$f"; git -C "$repo" archive "$c" wp-content | tar x -C "$tmp/$f"
	mkdir "$p/$f"; mv "$tmp/$f/wp-content/plugins/smj-ulm" "$p/$f/plugin"
	mv "$tmp/$f/wp-content/themes/smj-ulm" "$p/themes/smj-entwurf-$f"
	sed -i "s/^Theme Name:.*/Theme Name: SMJ Entwurf $(echo $f | tr ab AB)/" "$p/themes/smj-entwurf-$f/style.css"
done
mkdir -p "$ziel"; ziel=$(cd "$ziel" && pwd); rm -f "$ziel/smj-vergleich.zip"
(cd "$tmp" && zip -qr "$ziel/smj-vergleich.zip" smj-vergleich)
rm -rf "${tmp:?}"; echo "$ziel/smj-vergleich.zip"
