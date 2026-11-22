import { writeFile } from 'node:fs/promises'
import openapiTS, { astToString } from 'openapi-typescript'

const spec = new URL('../../../docs/api/openapi.yaml', import.meta.url)
const out = new URL('../src/schema.d.ts', import.meta.url)

// A broken spec mid-edit should not kill the watcher, just report and wait for the next save.
try {
  await writeFile(out, astToString(await openapiTS(spec)))
  console.log(`api types generated ${new Date().toLocaleTimeString()}`)
} catch (error) {
  console.error(`api types failed: ${error.message}`)
  process.exitCode = 1
}
