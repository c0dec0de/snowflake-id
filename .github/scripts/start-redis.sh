#!/usr/bin/env bash
set -euo pipefail

if ! command -v redis-server >/dev/null || ! command -v redis-cli >/dev/null; then
    sudo apt-get update -qq
    sudo apt-get install -y -qq redis-server
fi

wait_for_redis() {
    local port="$1" expected="$2"
    shift 2

    for attempt in {1..50}; do
        if [[ "$(redis-cli -p "$port" "$@" 2>/dev/null)" == *"$expected"* ]]; then
            return
        fi
        sleep 0.1
    done

    printf 'Redis on port %s did not report %s\n' "$port" "$expected" >&2
    return 1
}

redis_root=$(mktemp -d)
for port in 17679 17680 17681 17682; do
    node_dir="$redis_root/$port"
    mkdir "$node_dir"
    cluster_options=()
    if [[ "$port" != 17682 ]]; then
        cluster_options=(--cluster-enabled yes --cluster-config-file nodes.conf)
    fi
    redis-server --bind 127.0.0.1 --port "$port" --dir "$node_dir" \
        --save "" --appendonly no --daemonize yes --pidfile "$node_dir/redis.pid" \
        --logfile "$node_dir/server.log" "${cluster_options[@]}"
    wait_for_redis "$port" 'PONG' ping
done

redis-cli --cluster create 127.0.0.1:17679 127.0.0.1:17680 127.0.0.1:17681 --cluster-yes
for port in 17679 17680 17681; do
    wait_for_redis "$port" 'cluster_state:ok' cluster info
done

printf '%s\n' 'SNOWFLAKE_REDIS_PORT=17682' 'SNOWFLAKE_REDIS_CLUSTER_PORTS=17679,17680,17681' >> "$GITHUB_ENV"
