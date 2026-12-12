import { copyFile, mkdir, readdir, readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const sourceRoot = process.argv[2] ? path.resolve(process.argv[2]) : '';
const sourceCommit = process.argv[3] ?? '';

if (!sourceRoot || !/^[a-f0-9]{40}$/i.test(sourceCommit)) {
    throw new Error('Pass the path to a local uiverse-io/galaxy clone and its 40-character commit SHA.');
}

const sourceButtons = path.join(sourceRoot, 'Buttons');
const sourceLicense = path.join(sourceRoot, 'LICENSE');
const sourceFiles = (await readdir(sourceButtons, { withFileTypes: true }))
    .filter((entry) => entry.isFile() && entry.name.endsWith('.html'))
    .map((entry) => entry.name)
    .sort((left, right) => left.localeCompare(right));

if (sourceFiles.length === 0) {
    throw new Error(`No button snippets were found in ${sourceButtons}.`);
}

const outputRoot = path.join(projectRoot, 'resources', 'data', 'uiverse-buttons');
const snippetsRoot = path.join(outputRoot, 'snippets');

await mkdir(snippetsRoot, { recursive: true });

const items = [];

for (const filename of sourceFiles) {
    const source = await readFile(path.join(sourceButtons, filename), 'utf8');
    const id = path.basename(filename, '.html');
    const separator = id.indexOf('_');

    if (!/^[a-zA-Z0-9_-]+$/.test(id) || separator < 1 || separator === id.length - 1) {
        throw new Error(`Unexpected upstream filename: ${filename}`);
    }

    if (/<(?:script|iframe|object|embed|form|meta|base|link)\b|\son[a-z]+\s*=|javascript:/i.test(source)) {
        throw new Error(`Active or embedded content found in ${filename}; review before importing.`);
    }

    const attribution = source.match(/From Uiverse\.io by\s+([^<\r\n*]*?)\s+-\s*Tags:\s*([^<\r\n*]*?)(?:-->|\*\/)/i);

    if (!attribution) {
        throw new Error(`Creator/tag attribution could not be parsed from ${filename}.`);
    }

    const authorHandle = id.slice(0, separator);
    const slug = id.slice(separator + 1);
    const author = attribution[1].trim();
    const tags = attribution[2]
        .split(',')
        .map((tag) => tag.trim())
        .filter(Boolean);

    if (!author) {
        throw new Error(`Creator is empty in ${filename}.`);
    }

    items.push({
        id,
        filename,
        title: slug.replace(/[-_]+/g, ' ').replace(/\b\p{L}/gu, (letter) => letter.toUpperCase()),
        author,
        tags,
        sourceUrl: `https://uiverse.io/${encodeURIComponent(authorHandle)}/${encodeURIComponent(slug)}`,
        repositoryUrl: `https://github.com/uiverse-io/galaxy/blob/${sourceCommit}/Buttons/${encodeURIComponent(filename)}`,
    });

    await copyFile(path.join(sourceButtons, filename), path.join(snippetsRoot, filename));
}

await copyFile(sourceLicense, path.join(outputRoot, 'LICENSE'));
await writeFile(path.join(outputRoot, 'manifest.json'), `${JSON.stringify({ sourceCommit, importedAt: new Date().toISOString(), count: items.length, items }, null, 2)}\n`);
await writeFile(path.join(outputRoot, 'summary.json'), `${JSON.stringify({ sourceCommit, sourceUrl: 'https://uiverse.io/buttons', license: 'MIT', count: items.length }, null, 2)}\n`);
await writeFile(path.join(outputRoot, 'README.md'), `# Uiverse buttons snapshot\n\n- Source: https://github.com/uiverse-io/galaxy/tree/${sourceCommit}/Buttons\n- Commit: ${sourceCommit}\n- Imported button snippets: ${items.length}\n- License: MIT; see LICENSE.\n- Creator, Uiverse post, and repository source links are retained in manifest.json.\n- summary.json contains the small catalog count and source reference used by the Design Studio.\n\nRefresh from a local checkout:\n\n1. Clone the official repository and check out the Buttons directory.\n2. Run node tools/import-uiverse-buttons.mjs with the local clone path and its 40-character commit SHA.\n3. Review changes to the manifest, summary, snippets, and license before publishing.\n\nThe importer reads a local checkout only; it does not fetch source data during web requests.\n`);

console.log(`Imported ${items.length} Uiverse buttons from ${sourceCommit} into resources/data/uiverse-buttons.`);
