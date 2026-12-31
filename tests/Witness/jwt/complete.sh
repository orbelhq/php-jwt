#!/bin/sh
# Each project of this folder works alone. It only holds what differs, so it receives the rest here.
set -eu
cd "$(dirname "$0")"

complete() {
    (cd "$2" && tar c src migrations public program vendor) | tar x -C "$1" --skip-old-files
}

# PHPStan refuses a line without `audience`, so no file of the repository holds one.
line=src/Parcels/EntryPoints/OutsideAccounts.php
mkdir -p "faults/no-audience/$(dirname "$line")"
sed "s/, audience: 'depot'//" "$line" > "faults/no-audience/$line"

for project in own-phones faults/no-audience faults/empty-audience faults/two-companies faults/sign-in faults/recent-login \
    faults/api-keys faults/signed-requests; do
    complete "$project" .
done

complete faults/pushes own-phones
rm faults/pushes/src/Notifications/Infrastructure/ProjectPushAddresses.php
