const { app, BrowserWindow, shell } = require('electron');
const path = require('path');

const WEBSITE_URL = 'https://tradewithkay.com/';
const ALLOWED_ORIGINS = new Set([
  'https://tradewithkay.com',
  'https://www.tradewithkay.com',
]);

function isTrustedPage(rawUrl) {
  try {
    const url = new URL(rawUrl);
    return url.protocol === 'https:' && ALLOWED_ORIGINS.has(url.origin);
  } catch {
    return false;
  }
}

function openExternalLink(rawUrl) {
  try {
    const url = new URL(rawUrl);
    if (['https:', 'mailto:', 'tel:'].includes(url.protocol)) {
      shell.openExternal(url.href);
    }
  } catch {
    // Ignore malformed or unsupported external links.
  }
}

app.setName('KayXchange');

function createWindow() {
  const win = new BrowserWindow({
    width: 1280,
    height: 820,
    minWidth: 380,
    minHeight: 640,
    backgroundColor: '#0f1419',
    icon: path.join(__dirname, 'icon.png'),
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      contextIsolation: true,
      nodeIntegration: false,
      sandbox: true,
      webSecurity: true,
      allowRunningInsecureContent: false,
      webviewTag: false,
    },
  });

  win.setMenuBarVisibility(false);
  win.loadURL(WEBSITE_URL).catch(() => {
    win.loadURL(WEBSITE_URL);
  });

  win.webContents.setWindowOpenHandler(({ url }) => {
    if (isTrustedPage(url)) {
      // Keep same-site links inside the app instead of creating an unmanaged window.
      win.loadURL(url).catch(() => {});
    } else {
      openExternalLink(url);
    }
    return { action: 'deny' };
  });

  win.webContents.on('will-navigate', (event, url) => {
    if (!isTrustedPage(url)) {
      event.preventDefault();
      openExternalLink(url);
    }
  });

  win.webContents.on('will-redirect', (event, url) => {
    if (!isTrustedPage(url)) event.preventDefault();
  });
}

app.whenReady().then(() => {
  createWindow();

  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) {
      createWindow();
    }
  });
});

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') {
    app.quit();
  }
});
