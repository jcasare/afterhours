#!/usr/bin/env node
/**
 * Share your local stack with someone on another network.
 * Opens Cloudflare quick tunnels for the API and Reverb, points both .env files at them,
 * starts Metro with --tunnel, and restores the .env files on exit.
 *
 * Usage: pnpm share   (with `pnpm dev` already running)
 *        pnpm share --no-metro   (tunnels only; start Metro yourself)
 */
import { spawn, spawnSync } from 'node:child_process'
import { existsSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { resolve } from 'node:path'

const root = resolve(import.meta.dirname, '..')
const ENV = {
  api: resolve(root, 'apps/api/.env'),
  mobile: resolve(root, 'apps/mobile/.env'),
}
const backup = (file) => `${file}.share-backup`
const URL_PATTERN = /https:\/\/[a-z0-9-]+\.trycloudflare\.com/
const children = []

const log = (msg) => console.log(`\x1b[38;2;164;209;0m▸\x1b[0m ${msg}`)
const fail = (msg) => {
  console.error(`\x1b[31m✖\x1b[0m ${msg}`)
  shutdown(1)
}

function setEnv(file, values) {
  let text = readFileSync(file, 'utf8')
  for (const [key, value] of Object.entries(values)) {
    const line = `${key}=${value}`
    const pattern = new RegExp(`^#?\\s*${key}=.*$`, 'm')
    text = pattern.test(text) ? text.replace(pattern, line) : `${text.trimEnd()}\n${line}\n`
  }
  writeFileSync(file, text)
}

/** Put back any .env left edited by a previous run that didn't exit cleanly. */
function restore() {
  for (const file of Object.values(ENV)) {
    if (existsSync(backup(file))) {
      writeFileSync(file, readFileSync(backup(file)))
      rmSync(backup(file))
    }
  }
}

let stopping = false
function shutdown(code = 0) {
  if (stopping) return
  stopping = true
  for (const child of children) child.kill('SIGINT')
  restore()
  log('Tunnels closed and .env files restored.')
  process.exit(code)
}
process.on('SIGINT', () => shutdown(0))
process.on('SIGTERM', () => shutdown(0))

function tunnel(name, port) {
  return new Promise((done, reject) => {
    const child = spawn('cloudflared', ['tunnel', '--no-autoupdate', '--url', `http://localhost:${port}`], { stdio: ['ignore', 'pipe', 'pipe'] })
    children.push(child)
    const timer = setTimeout(() => reject(new Error(`${name} tunnel took too long to start`)), 30_000)
    const scan = (chunk) => {
      const match = chunk.toString().match(URL_PATTERN)
      if (match) {
        clearTimeout(timer)
        done(match[0])
      }
    }
    child.stdout.on('data', scan)
    child.stderr.on('data', scan)
    child.on('exit', (code) => !stopping && reject(new Error(`${name} tunnel exited (${code})`)))
  })
}

async function isUp(url) {
  try {
    await fetch(url, { signal: AbortSignal.timeout(2_000) })
    return true
  } catch {
    return false
  }
}

async function main() {
  restore()

  if (spawnSync('cloudflared', ['--version'], { stdio: 'ignore' }).error) {
    fail('cloudflared is not installed. Run: brew install cloudflared')
  }
  for (const file of Object.values(ENV)) {
    if (!existsSync(file)) fail(`Missing ${file}. Copy it from .env.example first.`)
  }
  if (!(await isUp('http://localhost:8000/up'))) {
    fail('The API is not answering on :8000. Start `pnpm dev` first.')
  }

  log('Opening tunnels…')
  const [api, live] = await Promise.all([tunnel('API', 8000), tunnel('Realtime', 8080)])

  for (const file of Object.values(ENV)) writeFileSync(backup(file), readFileSync(file))
  // `artisan serve` restarts itself when .env changes, so the API picks this up.
  setEnv(ENV.api, { APP_URL: api, APP_DEBUG: 'false' })
  setEnv(ENV.mobile, {
    EXPO_PUBLIC_API_URL: api,
    EXPO_PUBLIC_REVERB_HOST: new URL(live).hostname,
    EXPO_PUBLIC_REVERB_PORT: '443',
  })

  console.log(`
  API        ${api}
  Realtime   ${live}

  Sign-in codes for your friend land in Mailpit: http://localhost:8025
  Anyone with these links can reach your API. Ctrl+C closes everything.
`)

  if (process.argv.includes('--no-metro')) {
    log('Start Metro yourself with: pnpm dev:mobile -- --tunnel -c')
    return
  }

  log('Starting Metro over a tunnel (scan the QR from their dev build)…')
  const metro = spawn('pnpm', ['--filter', '@afterhours/mobile', 'start', '--tunnel', '-c'], { cwd: root, stdio: 'inherit' })
  children.push(metro)
  metro.on('exit', () => shutdown(0))
}

main().catch((error) => fail(error.message))
