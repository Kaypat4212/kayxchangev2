# KayXchange for Windows

This desktop app opens the live KayXchange website at `https://tradewithkay.com/` in a secured Electron window. Sign-in, balances, trades, and other platform data continue to come from the production website; an internet connection is required.

## Build on Windows

1. Install Node.js 22 or newer.
2. From this directory, run `npm ci`.
3. Run `npm run dist` to create both packages under `release/`:
   - `KayXchange-Setup-1.0.0-x64.exe` installs the app for the current Windows user.
   - `KayXchange-Portable-1.0.0-x64.exe` runs without an installer.

Use `npm run dist:installer` or `npm run dist:portable` to build one package type. The installer is per-user and creates Start Menu and optional desktop shortcuts. The app does not package production credentials or a local copy of customer data.

The distributed executable is not code-signed yet. Windows may show its normal unknown-publisher prompt until a KayXchange code-signing certificate is configured for release builds.

To publish the installer on the website, place the tested setup executable at
`storage/app/downloads/kayxchange-windows-x64.exe` on the server. The Windows
links serve that file when available and otherwise open the Windows web app
installation tab. Local Laravel environments can use the setup file in `release/`.
