// 規約の静的チェック（ソースのみ・ビルド不要）
//
// PHP（テーマ本体。scripts/ は対象外）:
//   defined('ABSPATH') || exit; が無い → fail
//   declare(strict_types=1); がある場合は、その直後（空行可）に上記 1 行があること
//
// 基準: AGENTS.md / ai-docs/architecture.md（PHP — ABSPATH）

import { readdirSync, readFileSync } from 'node:fs'
import { join, resolve, relative } from 'node:path'
import { fileURLToPath } from 'node:url'

const __dirname = fileURLToPath(new URL('.', import.meta.url))
const ROOT = resolve(__dirname, '..')
const PHP_SKIP_DIR_NAMES = new Set(['node_modules', 'dist', 'scripts', '.git', 'vendor'])

const ABSPATH_LINE = "defined('ABSPATH') || exit;"
const ABSPATH_RE = /defined\s*\(\s*['"]ABSPATH['"]\s*\)\s*\|\|\s*exit\s*;/
const DECLARE_RE = /^declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;\s*$/

let exitCode = 0

function failSoon() {
  exitCode = 1
}

function collectPhpFiles(dir, out = []) {
  for (const ent of readdirSync(dir, { withFileTypes: true })) {
    if (ent.name.startsWith('.')) continue
    const full = join(dir, ent.name)
    if (ent.isDirectory()) {
      if (PHP_SKIP_DIR_NAMES.has(ent.name)) continue
      collectPhpFiles(full, out)
      continue
    }
    if (ent.isFile() && ent.name.endsWith('.php')) out.push(full)
  }
  return out
}

const phpFiles = collectPhpFiles(ROOT).sort()
const phpFindings = []

for (const file of phpFiles) {
  const rel = relative(ROOT, file)
  const lines = readFileSync(file, 'utf8').split('\n')
  const absIndexes = []
  let declareIndex = -1

  lines.forEach((line, i) => {
    const t = line.trim()
    if (DECLARE_RE.test(t) && declareIndex < 0) declareIndex = i
    if (ABSPATH_RE.test(t)) absIndexes.push(i)
  })

  if (absIndexes.length === 0) {
    phpFindings.push({ rel, n: 0, detail: `${ABSPATH_LINE} が無い` })
    continue
  }
  if (absIndexes.length > 1) {
    phpFindings.push({
      rel,
      n: absIndexes[1] + 1,
      detail: `${ABSPATH_LINE} が複数ある（${absIndexes.map(i => i + 1).join(', ')} 行目）`,
    })
  }
  if (declareIndex >= 0) {
    let j = declareIndex + 1
    while (j < lines.length && lines[j].trim() === '') j++
    if (j >= lines.length || !ABSPATH_RE.test(lines[j].trim())) {
      phpFindings.push({
        rel,
        n: declareIndex + 1,
        detail: `declare(strict_types=1); の次（空行可）に ${ABSPATH_LINE} が無い`,
      })
    }
  }
}

console.log(`🧭  PHP ABSPATH チェック  （基準: AGENTS.md / ai-docs/architecture.md）`)
console.log(`    対象テーマ PHP（scripts/ 除外） ${phpFiles.length} 件  /  違反 ${phpFindings.length} 件\n`)

for (const f of phpFindings) {
  const loc = f.n ? `${f.rel}:${f.n}` : f.rel
  console.log(`  ❌  [ABSPATH]  ${loc}`)
  console.log(`        ${f.detail}`)
}

if (phpFindings.length > 0) {
  console.log(`\n⚠️   テーマ PHP は declare の直後（無ければ先頭付近）に ${ABSPATH_LINE}`)
  console.log('    scripts/ の PHP は対象外。詳細: AGENTS.md / ai-docs/architecture.md\n')
  failSoon()
} else {
  console.log('✅  PHP ABSPATH 規約違反なし\n')
}

if (exitCode !== 0) process.exit(exitCode)
