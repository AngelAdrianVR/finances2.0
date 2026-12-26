import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

const DEV_HOST = 'finances2.0.test';

// Herd/Valet certificate directories, in the same order laravel-vite-plugin looks them up.
const herdOrValetConfigDirs = [
    path.join(os.homedir(), 'Library', 'Application Support', 'Herd', 'config', 'valet'),
    path.join(os.homedir(), '.config', 'herd', 'config', 'valet'),
    path.join(os.homedir(), '.config', 'valet'),
];

// detectTls throws when Herd/Valet is not installed, so only enable it when the certificate exists.
const hasHerdOrValetTls = herdOrValetConfigDirs.some(
    (dir) =>
        fs.existsSync(path.join(dir, 'Certificates', `${DEV_HOST}.crt`)) &&
        fs.existsSync(path.join(dir, 'Certificates', `${DEV_HOST}.key`)),
);

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
            ...(hasHerdOrValetTls ? { detectTls: DEV_HOST } : {}),
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    // Escuchar en IPv4 (127.0.0.1) para evitar que Node se bindee solo a [::1]
    server: {
        host: '127.0.0.1',
    },
});