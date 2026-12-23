# NOC: Monitoramento de Chamados

Painel de NOC que acompanha os chamados de TI do GLPI em tempo real, feito para ficar aberto em uma TV ou monitor.

> Versão de demonstração: empresa, usuários e chamados são fictícios.

![Painel de chamados](docs/painel.png)

## O que faz

- Mostra chamados novos, em atendimento e pendentes, no total e por setor
- Atualiza os números a cada 10 segundos, sem recarregar a página
- Avisa no navegador quando entra um chamado novo
- Traz gráficos por status, prioridade, setor, localização e requerente
- Lista os 10 chamados abertos há mais tempo
- Ajusta o painel automaticamente ao tamanho da tela

## Tecnologias

PHP 8, MySQL/MariaDB (mysqli), JavaScript e Chart.js.

## Como rodar

1. Crie o banco e carregue os dados fictícios:

   ```bash
   mysql -u root -p < banco/estrutura.sql
   mysql -u root -p < banco/dados_ficticios.sql
   ```

2. Copie `.env.example` para `.env` e preencha com seu usuário e senha do banco.

3. Inicie o servidor:

   ```bash
   php -S localhost:8000
   ```

4. Abra <http://localhost:8000/mvp.php>.

Os gráficos carregam o Chart.js pela internet.

## Limitações

- O banco de exemplo tem só as colunas do GLPI usadas pelo painel.
- O painel não tem tela de login. Não exponha na internet sem adicionar autenticação.
