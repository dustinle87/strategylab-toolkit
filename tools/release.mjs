#!/usr/bin/env node
// node tools/release.mjs keygen           Create the signing key (once)
// node tools/release.mjs build "Notes"    Build dist/strategylab-toolkit.zip and update.json
import { createHash, createPrivateKey, createPublicKey, generateKeyPairSync, sign } from 'node:crypto';
import { cpSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { homedir, tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const slug = 'strategylab-toolkit';
// Kept outside the repository on purpose. Never commit it.
const keyFile = process.env.SLAB_SIGNING_KEY || join(homedir(), '.strategylab-toolkit', 'signing-key.pem');
const fail = (message) => { console.error(message); process.exit(1); };
const read = (file) => readFileSync(join(root, file), 'utf8');
const publicKey = (key) => Buffer.from(createPublicKey(key).export({ format: 'jwk' }).x, 'base64url').toString('base64');

const [command, notes = ''] = process.argv.slice(2);

if (command === 'keygen') {
	if (existsSync(keyFile)) fail(`A key already exists at ${keyFile}. Replacing it would stop updates on installed sites.`);
	const { privateKey } = generateKeyPairSync('ed25519');
	mkdirSync(dirname(keyFile), { recursive: true, mode: 0o700 });
	writeFileSync(keyFile, privateKey.export({ type: 'pkcs8', format: 'pem' }), { mode: 0o600 });
	console.log(`Private key: ${keyFile} (back this up somewhere safe)`);
	console.log(`public_key for config/update.php: ${publicKey(privateKey)}`);
} else if (command === 'build') {
	const main = read(`${slug}.php`);
	const header = (name) => main.match(new RegExp(`^ \\* ${name}:\\s+(.+)$`, 'm'))?.[1].trim();
	const version = header('Version');
	if (!main.includes(`'SLAB_VERSION', '${version}'`)) fail('The Version header and SLAB_VERSION do not match.');
	const config = read('config/update.php');
	const repo = config.match(/'repo'\s*=>\s*'([^']*)'/)?.[1];
	const configKey = config.match(/'public_key'\s*=>\s*'([^']*)'/)?.[1];
	if (!repo || !configKey) fail('Fill in repo and public_key in config/update.php first.');
	if (!existsSync(keyFile)) fail(`No signing key at ${keyFile}.`);
	const key = createPrivateKey(readFileSync(keyFile));
	if (publicKey(key) !== configKey) fail('The signing key does not match public_key in config/update.php.');

	const stage = mkdtempSync(join(tmpdir(), 'slab-'));
	for (const item of [`${slug}.php`, 'uninstall.php', 'src', 'modules', 'config', 'assets']) {
		cpSync(join(root, item), join(stage, slug, item), { recursive: true });
	}
	const zip = join(root, 'dist', `${slug}.zip`);
	mkdirSync(dirname(zip), { recursive: true });
	rmSync(zip, { force: true });
	execFileSync('zip', ['-qrX', zip, slug, '-x', '*.DS_Store'], { cwd: stage });
	rmSync(stage, { recursive: true });

	const sha256 = createHash('sha256').update(readFileSync(zip)).digest('hex');
	writeFileSync(join(root, 'update.json'), JSON.stringify({
		version,
		package: `https://github.com/${repo}/releases/download/v${version}/${slug}.zip`,
		sha256,
		signature: sign(null, Buffer.from(`${slug}|${version}|${sha256}`), key).toString('base64'),
		requires: header('Requires at least'),
		requires_php: header('Requires PHP'),
		notes,
	}, null, 2) + '\n');
	console.log(`Built ${version}. Upload dist/${slug}.zip to release v${version} first, then push update.json to main.`);
} else {
	fail('Usage: release.mjs keygen | build "Release notes"');
}
