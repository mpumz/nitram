# FE2 (React + Vite)

## Local setup

1. Start PHP API from project root (`F:\\nitram`):

```powershell
C:\Users\USER\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe -S 127.0.0.1:8089 -t F:\nitram
```

2. In this folder, install and run frontend:

```powershell
npm install
npm run dev
```

3. Open `http://127.0.0.1:5173`.

## API base URL

- Development API base is set in `.env.local`:
  - `VITE_API_BASE=http://127.0.0.1:8089/`
- Copy `.env.example` if you need to recreate env config.
