#!/usr/bin/env node
// bookshub Blob helper.
//
// Invoked by projects/bookshub/index.php from inside the container (Node >= 20)
// to mint presigned direct-upload URLs and to delete blobs. Reads
// BLOB_READ_WRITE_TOKEN from the process environment (injected by Vercel).
//
// Usage:
//   node presign.mjs put <pathname>   -> stdout: {"presignedUrl":"..."}
//   node presign.mjs del <blob-url>   -> deletes the blob
//
// Any failure prints a message to stderr and exits with code 1.
import { issueSignedToken, presignUrl, del } from '@vercel/blob';

const [, , action, target] = process.argv;

async function main() {
  if (!process.env.BLOB_READ_WRITE_TOKEN) {
    throw new Error('BLOB_READ_WRITE_TOKEN is not set');
  }

  if (action === 'put') {
    if (!target) throw new Error('usage: presign.mjs put <pathname>');

    const token = await issueSignedToken({
      pathname: target,
      operations: ['put'],
      validUntil: Date.now() + 60 * 60 * 1000,
    });

    const { presignedUrl } = await presignUrl(token, {
      operation: 'put',
      pathname: target,
      access: 'public', // the store is a public store
      addRandomSuffix: false, // URL must be constructible from prefix + pathname
      allowOverwrite: true,
    });

    process.stdout.write(JSON.stringify({ presignedUrl }) + '\n');
    return;
  }

  if (action === 'del') {
    if (!target) throw new Error('usage: presign.mjs del <blob-url>');
    // del() accepts a blob URL (or pathname) directly; the browser-facing URL
    // is what storage_delete() passes in.
    await del(target);
    return;
  }

  throw new Error('unknown action: ' + (action ?? '(none)'));
}

main().catch((err) => {
  process.stderr.write((err && err.message ? err.message : String(err)) + '\n');
  process.exit(1);
});
