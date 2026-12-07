const { app, BrowserWindow, dialog, shell } = require("electron");
const path = require("path");
const fs = require("fs");
const net = require("net");
const { spawn } = require("child_process");

const PORT = 8787;
const HOST = "127.0.0.1";
let phpProcess = null;
let mainWindow = null;

function copyAppData() {
  // Durante o desenvolvimento, use a pasta do projeto diretamente.
  // Isso evita cópias desnecessárias para AppData e facilita editar/testar.
  if (!app.isPackaged) {
    return path.resolve(__dirname, "..");
  }

  const destination = path.join(app.getPath("userData"), "nausicaa");
  const source = path.join(process.resourcesPath, "appdata");

  fs.mkdirSync(destination, { recursive: true });

  for (const folder of ["frontend", "backend", "banco"]) {
    const from = path.join(source, folder);
    const to = path.join(destination, folder);

    if (!fs.existsSync(from)) {
      throw new Error("Pasta do aplicativo não encontrada: " + from);
    }

    // Copia cada pasta individualmente; também recupera instalações parciais.
    if (!fs.existsSync(to)) {
      fs.cpSync(from, to, { recursive: true, force: true });
    }
  }

  const example = path.join(destination, "backend", "config", "config.exemplo.php");
  const config = path.join(destination, "backend", "config", "config.php");

  if (!fs.existsSync(config) && fs.existsSync(example)) {
    fs.copyFileSync(example, config);
  }

  return destination;
}

function tcpAvailable(port) {
  return new Promise(resolve => {
    const socket = net.createConnection({ host: HOST, port });
    socket.setTimeout(1200);
    socket.once("connect", () => { socket.destroy(); resolve(true); });
    socket.once("error", () => resolve(false));
    socket.once("timeout", () => { socket.destroy(); resolve(false); });
  });
}

function waitForServer(url, attempts = 35) {
  return new Promise((resolve, reject) => {
    let count = 0;
    const check = () => {
      require("http").get(url, response => {
        response.resume();
        resolve();
      }).on("error", () => {
        if (++count >= attempts) return reject(new Error("O servidor PHP não iniciou."));
        setTimeout(check, 400);
      });
    };
    check();
  });
}

async function createWindow() {
  const projectRoot = copyAppData();
  const phpPath = process.env.NAUSICAA_PHP || "C:\\xampp\\php\\php.exe";

  if (!fs.existsSync(phpPath)) {
    await dialog.showMessageBox({
      type: "error",
      title: "PHP não encontrado",
      message: "Não encontrei o PHP do XAMPP.",
      detail: "Instale o XAMPP ou defina a variável NAUSICAA_PHP com o caminho de php.exe. Caminho esperado: " + phpPath
    });
    app.quit();
    return;
  }

  if (!(await tcpAvailable(3306))) {
    await dialog.showMessageBox({
      type: "warning",
      title: "MySQL desligado",
      message: "O banco de dados MySQL não está em execução.",
      detail: "Abra o XAMPP Control Panel e inicie o MySQL. Na primeira execução, importe banco/database.sql pelo phpMyAdmin."
    });
    app.quit();
    return;
  }

  phpProcess = spawn(phpPath, ["-S", HOST + ":" + PORT, "-t", projectRoot], {
    cwd: projectRoot,
    windowsHide: true,
    stdio: "ignore"
  });
  phpProcess.on("error", error => console.error("[Nausicaä] PHP:", error));

  try {
    await waitForServer("http://" + HOST + ":" + PORT + "/backend/api/sessao.php");
  } catch (error) {
    await dialog.showMessageBox({ type: "error", title: "Falha ao iniciar", message: error.message });
    app.quit();
    return;
  }

  mainWindow = new BrowserWindow({
    width: 1440,
    height: 900,
    minWidth: 960,
    minHeight: 640,
    show: false,
    autoHideMenuBar: true,
    title: "Nausicaä — Biblioteca dos Conflitos",
    webPreferences: {
      contextIsolation: true,
      nodeIntegration: false,
      sandbox: true
    }
  });

  mainWindow.once("ready-to-show", () => mainWindow.show());
  mainWindow.webContents.setWindowOpenHandler(({ url }) => {
    if (url.startsWith("https://") || url.startsWith("http://")) shell.openExternal(url);
    return { action: "deny" };
  });
  mainWindow.on("closed", () => { mainWindow = null; });
  await mainWindow.loadURL("http://" + HOST + ":" + PORT + "/frontend/index.html");
}

app.whenReady().then(createWindow);
app.on("window-all-closed", () => app.quit());
app.on("before-quit", () => {
  if (phpProcess && !phpProcess.killed) phpProcess.kill();
});
