#!/bin/sh
# O arquivo é atualizado pelo WorkerHeartbeatListener a cada ciclo do worker.
file="${WORKER_HEARTBEAT_FILE:-/tmp/worker-heartbeat}"
max_age="${WORKER_HEARTBEAT_MAX_AGE:-900}"

[ -f "$file" ] || exit 1
age=$(( $(date +%s) - $(stat -c %Y "$file") ))
[ "$age" -le "$max_age" ]
