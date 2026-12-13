// Accessibility tests of the public site in a browser (Playwright + axe-core):
// `npm run test:a11y`. They open the demo (Vale Exemplo, `php bin/nata.php seed`)
// in the development database, served by `php -S` on A11Y_PORT (8792), and use
// the Chrome installed on the machine (no browser download).
import { defineConfig } from '@playwright/test';

const port = process.env.A11Y_PORT || '8792';
const host = process.env.A11Y_HOST || 'vale-exemplo.localhost';

export default defineConfig({
    testDir: './tests/a11y',
    fullyParallel: false,
    workers: 1,
    reporter: 'list',
    use: {
        baseURL: `http://${host}:${port}`,
        channel: 'chrome',
        launchOptions: { args: [`--host-resolver-rules=MAP ${host} 127.0.0.1`] },
    },
    webServer: {
        command: `php -S 127.0.0.1:${port} -t public bin/dev-server.php`,
        port: Number(port),
        reuseExistingServer: true,
        stdout: 'ignore',
        stderr: 'ignore',
        timeout: 30000,
    },
});
