# Simulador de Filas em Tandem (PHP)

Este é um simulador de eventos discretos para analisar um sistema de filas, desenvolvido em PHP.

## Como Executar

Siga os passos abaixo para rodar a simulação.

### 1. Instale o PHP

Você precisa do PHP instalado para ser usado na linha de comando. Se ainda não o tiver, use um dos comandos abaixo para o seu sistema operacional.

-   **Windows (via Chocolatey):**
    Abra o PowerShell como Administrador e execute:
    ```powershell
    choco install php
    ```

-   **macOS (via Homebrew):**
    Abra o Terminal e execute:
    ```bash
    brew install php
    ```

-   **Linux (Debian/Ubuntu):**
    Abra o Terminal e execute:
    ```bash
    sudo apt update && sudo apt install php-cli
    ```

Após a instalação, feche e abra um novo terminal para garantir que o comando `php` seja reconhecido.

### 2. Rode o Simulador

No seu terminal, execute os seguintes comandos para baixar o código e rodar o script:

```bash
# 1. Clone o repositório
git clone [https://github.com/leonardodondoni/simulador-filas-tandem.git](https://github.com/leonardodondoni/simulador-filas-tandem.git)

# 2. Entre na pasta do projeto
cd simulador-filas-tandem

# 3. Execute o simulador
php simulator.php