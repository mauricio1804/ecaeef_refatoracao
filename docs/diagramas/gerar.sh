#!/usr/bin/env bash
# Gera as imagens (SVG e PNG) dos diagramas da documentação.
#
# Fontes:
#   - blocos ```mermaid dos arquivos docs/*.md que começam com a linha "%% arquivo: <nome>"
#   - arquivos docs/diagramas/*.mmd
#
# Requer Node.js e um Chromium/Chrome instalado. Uso: docs/diagramas/gerar.sh
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
DOCS="$(dirname "$DIR")"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT

# 1. Extrai os blocos marcados dos .md para .mmd temporários
python3 - "$DOCS" "$WORK" <<'PY'
import pathlib, re, sys
docs, work = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
for md in docs.glob('*.md'):
    for block in re.findall(r'```mermaid\n(.*?)```', md.read_text(encoding='utf-8'), re.S):
        m = re.match(r'%% arquivo: ([\w-]+)\n', block)
        if m:
            (work / f'{m.group(1)}.mmd').write_text(block, encoding='utf-8')
PY
cp "$DIR"/*.mmd "$WORK"/ 2>/dev/null || true

# 2. Localiza o navegador usado pelo mermaid-cli
BROWSER="${PUPPETEER_EXECUTABLE_PATH:-$(command -v chromium || command -v chromium-browser || command -v google-chrome || true)}"
[ -n "$BROWSER" ] || { echo "Instale o Chromium ou defina PUPPETEER_EXECUTABLE_PATH"; exit 1; }
printf '{"executablePath": "%s", "args": ["--no-sandbox"]}\n' "$BROWSER" > "$WORK/puppeteer.json"
printf '{"theme": "default", "flowchart": {"htmlLabels": true}}\n' > "$WORK/mermaid.json"

# 3. Gera SVG e PNG de cada diagrama
for src in "$WORK"/*.mmd; do
    name="$(basename "$src" .mmd)"
    for ext in svg png; do
        PUPPETEER_SKIP_DOWNLOAD=1 npx -y @mermaid-js/mermaid-cli@11.4.2 \
            -i "$src" -o "$DIR/$name.$ext" -p "$WORK/puppeteer.json" -c "$WORK/mermaid.json" \
            -b white -w 2400 $([ "$ext" = png ] && echo "-s 2") -q
    done
    echo "✓ $name"
done
