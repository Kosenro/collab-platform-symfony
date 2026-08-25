const { spawn } = require('child_process');
const path = require('path');

function runCommand(command, args, cwd, name) {
  const proc = spawn(command, args, {
    cwd,
    shell: true,
    stdio: 'inherit',
  });

  proc.on('close', (code) => {
    console.log(`[${name}] exited with code ${code}`);
  });
}

const frontPath = path.join(__dirname, 'front');
const apiPath = path.join(__dirname, 'api');

runCommand('npm', ['run', 'dev'], frontPath, 'VITE');
runCommand('symfony', ['server:start'], apiPath, 'SYMFONY');
