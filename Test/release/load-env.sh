# Carga Test/release/.env.local (no versionado) con las variables de las pruebas: usuario, clave,
# instalación, URL... Cada línea es VARIABLE=valor. Lo que ya venga del entorno tiene prioridad, así que
# `FS_PASS=otra Test/release/run-local.sh` sigue funcionando. Se usa con: source "$HERE/load-env.sh"
_env_file="${RELEASE_ENV_FILE:-$HERE/.env.local}"
if [ -f "$_env_file" ]; then
  while IFS= read -r _line || [ -n "$_line" ]; do
    _line="${_line%$'\r'}"
    [[ "$_line" =~ ^[[:space:]]*(#|$) ]] && continue
    [[ "$_line" =~ ^[[:space:]]*(export[[:space:]]+)?([A-Za-z_][A-Za-z0-9_]*)=(.*)$ ]] || continue
    _key="${BASH_REMATCH[2]}"
    _val="${BASH_REMATCH[3]}"
    if [[ "$_val" =~ ^\"(.*)\"$ ]] || [[ "$_val" =~ ^\'(.*)\'$ ]]; then _val="${BASH_REMATCH[1]}"; fi
    [ -z "${!_key+x}" ] && export "$_key=$_val"
  done < "$_env_file"
fi
unset _env_file _line _key _val
