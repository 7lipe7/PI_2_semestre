# Migrations do banco

Arquivos numerados para atualizar bancos que **já existem**. O `init.sql` (pasta acima) só roda na primeira subida do container, com volume limpo.

| Arquivo | O que faz |
|---|---|
| `001_status_andamento.sql` | Adiciona o status `andamento` ao ENUM de `agendamentos` e do histórico |
| `002_historico_fk_cascade.sql` | `fk_historico_agendamento` passa de `RESTRICT` para `CASCADE` (excluir agendamento apaga o histórico dele) |
| `003_login_tentativas.sql` | Cria `login_tentativas`, o contador de tentativas para o bloqueio de força bruta do login |
| `004_indices_busca.sql` | Cria os índices de busca por nome e de filtro por status/data nas listagens |
| `005_endereco_proprietarios.sql` | Adiciona `endereco` aos proprietários e mantém registros existentes com endereço vazio |
| `006_remover_trigger_historico.sql` | Remove o trigger legado; o PHP grava o histórico na mesma transação |
| `007_indice_status_data_hora.sql` | Adiciona o índice composto usado pelo filtro e cursor da listagem |
| `008_agendamentos_usuario.sql` | Vincula cada agendamento à conta que o criou e limita seu acesso |
| `009_indices_agenda_por_usuario.sql` | Alinha os índices às consultas paginadas da agenda e do histórico |

## Regra

Mudou o schema? Faça **as duas** coisas:

1. Atualize o `docker/php/db/init.sql`;
2. Crie o próximo arquivo numerado aqui (ex.: `004_....sql`), com comandos idempotentes sempre que possível (`ALTER ... MODIFY`, `IF NOT EXISTS`).

## Como aplicar

```bash
docker compose exec -T db sh -c 'exec mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < docker/php/db/migrations/001_status_andamento.sql
```

Rode **na ordem numérica** — por exemplo, sem a `003` o login quebra com
`Table 'petshop.login_tentativas' doesn't exist`, porque o PHP consulta essa
tabela a cada tentativa de login.

A migration `008` atribui agendamentos antigos automaticamente somente quando
há exatamente uma conta. Se houver várias contas, revise e atribua os registros
sem `usuario_id` manualmente antes de permitir que as contas os gerenciem. O
`src/init_db.php` já cria essa coluna; não aplique a migration `008` em um banco
que já tenha `agendamentos.usuario_id`.

`006_remover_trigger_historico.sql` é somente para instalações MySQL existentes.
Não rode esse arquivo no TiDB: o TiDB não oferece suporte a triggers.
`007_indice_status_data_hora.sql` pode ser aplicado ao TiDB depois das migrations
anteriores aplicáveis. No TiDB, pule a migration `006`, que é exclusiva do MySQL.
`009_indices_agenda_por_usuario.sql` substitui o índice de status/data/hora por
índices que começam pelo usuário e adiciona o índice composto do histórico.
Como alternativa, executar `src/init_db.php` cria os índices ausentes e remove os
índices obsoletos; use apenas uma das duas opções.

O schema não é mais verificado em cada requisição web. Em instalações existentes,
aplique as migrations pendentes na ordem antes de publicar a nova versão. `src/init_db.php`
continua disponível para execução manual e aplica as verificações de compatibilidade.

Nunca use `docker compose down -v` para "consertar" o banco: o `-v` apaga o volume `db_data` com todos os dados. Em caso de dúvida, rode os arquivos na ordem numérica.
