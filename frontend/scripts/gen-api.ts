import { writeFile } from 'node:fs/promises'
import openapiTS, { astToString } from 'openapi-typescript'
import ts from 'typescript'

const SOURCE = new URL('http://127.0.0.1:8000/docs/api.json')
const OUTPUT = new URL('../src/api/schema.d.ts', import.meta.url)

const generated = astToString(await openapiTS(SOURCE))
const sourceFile = ts.createSourceFile('schema.d.ts', generated, ts.ScriptTarget.Latest, false, ts.ScriptKind.TS)
const printer = ts.createPrinter({ removeComments: true })

await writeFile(OUTPUT, printer.printFile(sourceFile))
