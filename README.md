# Impressão Moderna (`modernprint`) — GLPI

Plugin para **GLPI 10.0+ / 11 / 12** que adiciona uma aba **Impressão Moderna** dentro dos chamados com layouts otimizados para impressão A4, alto contraste em impressoras preto e branco, logotipo institucional e controle de visibilidade antes de imprimir.

## Modelos de Impressão Disponíveis

1. **Recolhimento de Dispositivo (`mode=pickup`):**
   * Comprovante enxuto para retirada de equipamentos no local.
   * Exibe dados do chamado, equipamentos vinculados (`glpi_items_tickets`), defeito relatado, tarefas de recolhimento, campo para observações/acessórios e linha de assinatura do responsável no local.
2. **Liberação de Equipamento (`mode=release`):**
   * Canhoto de balcão em formato meia-folha com linha pontilhada de corte (`✂`) e opção de **2 vias na mesma folha A4**.
   * Preenchimento automático de Cliente/Entidade, Equipamento, Patrimônio/Serial e Ordem de Serviço (`ID / Ano`), com campos editáveis na tela antes da impressão.
   * Seletor rápido de situação (`Bom para o uso`, `Aguardando peça`, `Devolvendo sem a solução do problema`) e data automática.
3. **Cópia Completa do Atendimento (`mode=full`):**
   * Relatório técnico completo com histórico cronológico de acompanhamentos, tarefas e solução.
   * Exibe anexos e miniaturas de imagens agrupados junto à abertura ou a cada etapa correspondente.
   * Encurtamento visual automático de URLs longas e caixinhas na barra superior para mostrar/ocultar Acompanhamentos, Tarefas, Solução, Anexos, Itens Privados e Assinaturas.

## Personalização do Logotipo

O plugin suporta duas formas de exibir a logo no cabeçalho dos documentos:
* **Por arquivo (recomendado):** Salve a imagem em `modernprint/public/img/logo.png`.
* **Por Base64:** Cole a string `data:image/png;base64,...` na constante `LOGO_BASE64` em `inc/print.class.php`.

## Requisitos

* GLPI `>= 10.0.0` (compatível com GLPI 11 e 12)
* PHP `>= 8.0`

## Instalação

1. Copie a pasta `modernprint` para o diretório `plugins/` do GLPI.
2. Ajuste as permissões (`chown -R www-data:www-data /var/www/glpi/plugins/modernprint`).
3. Acesse **Configurar > Plug-ins**, instale e ative o **Modern Print**.
4. Abra qualquer chamado e acesse a aba **Impressão Moderna**.
