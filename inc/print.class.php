<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

class PluginModernprintPrint extends CommonGLPI {

    // Opcional: cole aqui o codigo Base64 da sua logo ou salve o arquivo em public/img/logo.png
    private const LOGO_BASE64 = '';

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if ($item instanceof Ticket && !$item->isNewItem()) {
            return self::createTabEntry(__('Impressao Moderna', 'modernprint'), 0, null, 'fas fa-print');
        }
        return '';
    }
    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        global $CFG_GLPI;

        if ($item instanceof Ticket && !$item->isNewItem()) {
            $id = (int)$item->getID();
            if ($id <= 0 || !$item->can($id, READ)) {
                return false;
            }

            $baseUrl    = $CFG_GLPI['root_doc'] . '/plugins/modernprint/front/print.php?id=' . $id;
            $pickupUrl  = htmlspecialchars($baseUrl . '&mode=pickup', ENT_QUOTES, 'UTF-8');
            $releaseUrl = htmlspecialchars($baseUrl . '&mode=release', ENT_QUOTES, 'UTF-8');
            $fullUrl    = htmlspecialchars($baseUrl . '&mode=full', ENT_QUOTES, 'UTF-8');

            echo '<div class="card my-3 shadow-sm"><div class="card-body py-4">';
            echo '<h3 class="card-title text-center mb-4"><i class="fas fa-print me-2 text-primary"></i>Selecione o Modelo de Impressão - Chamado #' . $id . '</h3>';
            echo '<div class="row g-3 justify-content-center">';

            echo '<div class="col-12 col-md-4">';
            echo '<div class="card h-100 border-primary">';
            echo '<div class="card-body text-center d-flex flex-column justify-content-between">';
            echo '<div><h4 class="text-primary mb-2"><i class="fas fa-laptop-medical me-1"></i> 1. Recolhimento de Dispositivo</h4>';
            echo '<p class="text-muted small">Comprovante enxuto com dados do chamado, equipamentos vinculados, tarefas de recolhimento e assinatura do responsável no local.</p></div>';
            echo '<a href="' . $pickupUrl . '" target="_blank" class="btn btn-outline-primary fw-bold w-100 mt-2"><i class="fas fa-file-signature me-1"></i> Imprimir Recolhimento</a>';
            echo '</div></div></div>';

            echo '<div class="col-12 col-md-4">';
            echo '<div class="card h-100 border-primary">';
            echo '<div class="card-body text-center d-flex flex-column justify-content-between">';
            echo '<div><h4 class="text-primary mb-2"><i class="fas fa-clipboard-check me-1"></i> 2. Liberação de Equipamento</h4>';
            echo '<p class="text-muted small">Canhoto de balcão (meia folha com linha de corte) para entrega ao usuário, com situação do equipamento e assinatura.</p></div>';
            echo '<a href="' . $releaseUrl . '" target="_blank" class="btn btn-outline-primary fw-bold w-100 mt-2"><i class="fas fa-receipt me-1"></i> Imprimir Liberação</a>';
            echo '</div></div></div>';

            echo '<div class="col-12 col-md-4">';
            echo '<div class="card h-100 border-primary">';
            echo '<div class="card-body text-center d-flex flex-column justify-content-between">';
            echo '<div><h4 class="text-primary mb-2"><i class="fas fa-file-alt me-1"></i> 3. Cópia Completa do Atendimento</h4>';
            echo '<p class="text-muted small">Relatório técnico completo com histórico de acompanhamentos, tarefas, solução e anexos em cada etapa.</p></div>';
            echo '<a href="' . $fullUrl . '" target="_blank" class="btn btn-primary fw-bold w-100 mt-2"><i class="fas fa-print me-1"></i> Imprimir Cópia Completa</a>';
            echo '</div></div></div>';

            echo '</div></div></div>';
        }
        return true;
    }


    public static function renderPrintPage(int $id, string $mode = 'full'): void {
        global $DB, $CFG_GLPI;

        $ticket = new Ticket();
        if (!$ticket->getFromDB($id)) {
            Html::displayNotFoundError();
        }

        $fields   = $ticket->fields;
        $isPickup  = ($mode === 'pickup');
        $isRelease = ($mode === 'release');

        $entityName = 'Entidade Raiz';
        if (!empty($fields['entities_id'])) {
            $entity = new Entity();
            if ($entity->getFromDB((int)$fields['entities_id'])) {
                $entityName = $entity->fields['completename'] ?? $entity->fields['name'];
            }
        }

        $categoryName = 'Sem categoria';
        if (!empty($fields['itilcategories_id'])) {
            $cat = new ITILCategory();
            if ($cat->getFromDB((int)$fields['itilcategories_id'])) {
                $categoryName = $cat->fields['completename'] ?? $cat->fields['name'];
            }
        }

        $locationName = 'Nao informado';
        if (!empty($fields['locations_id'])) {
            $loc = new Location();
            if ($loc->getFromDB((int)$fields['locations_id'])) {
                $locationName = $loc->fields['completename'] ?? $loc->fields['name'];
            }
        }
        $requesters  = [];
        $technicians = [];
        $actorsIt = $DB->request([
            'SELECT' => ['users_id', 'type', 'alternative_email'],
            'FROM'   => 'glpi_tickets_users',
            'WHERE'  => ['tickets_id' => $id]
        ]);

        foreach ($actorsIt as $actor) {
            $userName = '';
            if (!empty($actor['users_id'])) {
                $userName = self::getUserName((int)$actor['users_id']);
            } elseif (!empty($actor['alternative_email'])) {
                $userName = (string)$actor['alternative_email'];
            }

            if ($userName !== '') {
                $tType = (int)$actor['type'];
                if ($tType === CommonITILActor::REQUESTER) {
                    $requesters[] = $userName;
                } elseif ($tType === CommonITILActor::ASSIGN) {
                    $technicians[] = $userName;
                }
            }
        }

        $linkedAssets = [];
        if ($DB->tableExists('glpi_items_tickets')) {
            $itemsIt = $DB->request([
                'SELECT' => ['itemtype', 'items_id'],
                'FROM'   => 'glpi_items_tickets',
                'WHERE'  => ['tickets_id' => $id]
            ]);
            foreach ($itemsIt as $itRow) {
                $itemType = (string)$itRow['itemtype'];
                $itemId   = (int)$itRow['items_id'];
                if (class_exists($itemType) && $itemId > 0) {
                    $asset = new $itemType();
                    if ($asset->getFromDB($itemId)) {
                        $aName   = $asset->fields['name'] ?? ('#' . $itemId);
                        $serial  = $asset->fields['serial'] ?? '';
                        $other   = $asset->fields['otherserial'] ?? '';
                        $details = [];
                        if ($serial !== '') {
                            $details[] = 'S/N: ' . $serial;
                        }
                        if ($other !== '') {
                            $details[] = 'Patrimonio: ' . $other;
                        }
                        $linkedAssets[] = [
                            'type'    => $itemType::getTypeName(1),
                            'name'    => $aName,
                            'details' => !empty($details) ? implode(' | ', $details) : '-'
                        ];
                    }
                }
            }
        }

        $attachmentsByParent = [
            'Ticket'       => [],
            'ITILFollowup' => [],
            'TicketTask'   => [],
            'ITILSolution' => [],
        ];

        if ($DB->tableExists('glpi_documents_items') && $DB->tableExists('glpi_documents')) {
            $docOr = [
                [
                    'glpi_documents_items.itemtype' => 'Ticket',
                    'glpi_documents_items.items_id' => $id
                ]
            ];

            $subMap = [
                'ITILFollowup' => ['table' => 'glpi_itilfollowups', 'where' => ['itemtype' => 'Ticket', 'items_id' => $id]],
                'TicketTask'   => ['table' => 'glpi_tickettasks',   'where' => ['tickets_id' => $id]],
                'ITILSolution' => ['table' => 'glpi_itilsolutions', 'where' => ['itemtype' => 'Ticket', 'items_id' => $id]],
            ];

            foreach ($subMap as $subType => $cfg) {
                if ($DB->tableExists($cfg['table'])) {
                    $subIds = [];
                    $subIt = $DB->request([
                        'SELECT' => ['id'],
                        'FROM'   => $cfg['table'],
                        'WHERE'  => $cfg['where']
                    ]);
                    foreach ($subIt as $sr) {
                        $subIds[] = (int)$sr['id'];
                    }
                    if (!empty($subIds)) {
                        $docOr[] = [
                            'glpi_documents_items.itemtype' => $subType,
                            'glpi_documents_items.items_id' => $subIds
                        ];
                    }
                }
            }

            $docIt = $DB->request([
                'SELECT' => [
                    'glpi_documents_items.itemtype',
                    'glpi_documents_items.items_id',
                    'glpi_documents.id',
                    'glpi_documents.name',
                    'glpi_documents.filename',
                    'glpi_documents.mime',
                    'glpi_documents.date_creation'
                ],
                'FROM' => 'glpi_documents_items',
                'INNER JOIN' => [
                    'glpi_documents' => [
                        'ON' => ['glpi_documents_items' => 'documents_id', 'glpi_documents' => 'id']
                    ]
                ],
                'WHERE' => [
                    'glpi_documents.is_deleted' => 0,
                    'OR' => $docOr
                ],
                'ORDER' => ['glpi_documents.date_creation ASC']
            ]);

            foreach ($docIt as $doc) {
                $pType   = (string)$doc['itemtype'];
                $pId     = (int)$doc['items_id'];
                $docId   = (int)$doc['id'];
                $mime    = (string)($doc['mime'] ?? '');
                $isImage = (strpos($mime, 'image/') === 0);
                $docUrl  = $CFG_GLPI['root_doc'] . '/front/document.send.php?docid=' . $docId . '&tickets_id=' . $id;

                $attachmentsByParent[$pType][$pId][] = [
                    'id'       => $docId,
                    'name'     => (string)($doc['name'] ?? ''),
                    'filename' => (string)($doc['filename'] ?? ''),
                    'is_image' => $isImage,
                    'url'      => $docUrl,
                    'date'     => !empty($doc['date_creation']) ? Html::convDateTime((string)$doc['date_creation']) : '-'
                ];
            }
        }
        $timeline = [];
	if (!$isPickup && !$isRelease) {
            $fupIt = $DB->request([
                'FROM'  => 'glpi_itilfollowups',
                'WHERE' => ['itemtype' => 'Ticket', 'items_id' => $id],
                'ORDER' => ['date ASC']
            ]);
            foreach ($fupIt as $fup) {
                $timeline[] = [
                    'id'         => (int)$fup['id'],
                    'itemtype'   => 'ITILFollowup',
                    'kind'       => 'followup',
                    'date'       => $fup['date'],
                    'author'     => self::getUserName((int)$fup['users_id']),
                    'content'    => (string)($fup['content'] ?? ''),
                    'is_private' => !empty($fup['is_private']),
                    'duration'   => 0
                ];
            }

            $solIt = $DB->request([
                'FROM'  => 'glpi_itilsolutions',
                'WHERE' => ['itemtype' => 'Ticket', 'items_id' => $id],
                'ORDER' => ['date_creation ASC']
            ]);
            foreach ($solIt as $sol) {
                $timeline[] = [
                    'id'         => (int)$sol['id'],
                    'itemtype'   => 'ITILSolution',
                    'kind'       => 'solution',
                    'date'       => $sol['date_creation'],
                    'author'     => self::getUserName((int)$sol['users_id']),
                    'content'    => (string)($sol['content'] ?? ''),
                    'is_private' => false,
                    'duration'   => 0
                ];
            }
        }

        $taskIt = $DB->request([
            'FROM'  => 'glpi_tickettasks',
            'WHERE' => ['tickets_id' => $id],
            'ORDER' => ['date ASC']
        ]);
        foreach ($taskIt as $task) {
            $timeline[] = [
                'id'         => (int)$task['id'],
                'itemtype'   => 'TicketTask',
                'kind'       => 'task',
                'date'       => $task['date'],
                'author'     => self::getUserName((int)$task['users_id']),
                'content'    => (string)($task['content'] ?? ''),
                'is_private' => !empty($task['is_private']),
                'duration'   => (int)($task['actiontime'] ?? 0)
            ];
        }

        usort($timeline, static function ($a, $b) {
            return strcmp((string)$a['date'], (string)$b['date']);
        });

        $title        = htmlspecialchars((string)($fields['name'] ?? 'Sem titulo'), ENT_QUOTES, 'UTF-8');
        $statusLabel  = htmlspecialchars(Ticket::getStatus((int)($fields['status'] ?? 0)), ENT_QUOTES, 'UTF-8');
        $typeLabel    = htmlspecialchars(Ticket::getTicketTypeName((int)($fields['type'] ?? 0)), ENT_QUOTES, 'UTF-8');
        $priorityName = htmlspecialchars(Ticket::getPriorityName((int)($fields['priority'] ?? 3)), ENT_QUOTES, 'UTF-8');

        $openDate  = !empty($fields['date']) ? Html::convDateTime($fields['date']) : '-';
        $solveDate = !empty($fields['solvedate']) ? Html::convDateTime($fields['solvedate']) : '-';
        $dueDate   = !empty($fields['time_to_resolve']) ? Html::convDateTime($fields['time_to_resolve']) : 'Nao definido';

        $reqStr  = !empty($requesters) ? htmlspecialchars(implode(', ', $requesters), ENT_QUOTES, 'UTF-8') : 'Nao informado';
        $techStr = !empty($technicians) ? htmlspecialchars(implode(', ', $technicians), ENT_QUOTES, 'UTF-8') : 'Nao atribuido';

        $cleanDesc = self::cleanHtmlContent((string)($fields['content'] ?? ''));
        $printedAt = date('d/m/Y H:i');

        $logoSrc = '';
        if (self::LOGO_BASE64 !== '') {
            $logoSrc = self::LOGO_BASE64;
        } else {
            $logoFile = Plugin::getPhpDir('modernprint') . '/public/img/logo.png';
            if (file_exists($logoFile)) {
                $logoSrc = htmlspecialchars($CFG_GLPI['root_doc'] . '/plugins/modernprint/public/img/logo.png', ENT_QUOTES, 'UTF-8');
            }
        }

        $docHeading = $isPickup
            ? 'TERMO DE RECOLHIMENTO DE EQUIPAMENTO'
            : 'RELATÓRIO COMPLETO DE ATENDIMENTO';

        $accentColor = $isPickup ? '#1e3a8a' : '#1d4ed8';
        $badgeBg     = '#eff6ff';
        $badgeColor  = '#1e3a8a';

        $switchModeUrl = htmlspecialchars(
            '?id=' . $id . '&mode=' . ($isPickup ? 'full' : 'pickup'),
            ENT_QUOTES,
            'UTF-8'
        );
        $switchModeLabel = $isPickup
            ? 'Mudar para Cópia Completa'
            : 'Mudar para Recolhimento';
        if ($isRelease) {
            $mesesPt = [
                '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Marco', '04' => 'Abril',
                '05' => 'Maio', '06' => 'Junho', '07' => 'Julho', '08' => 'Agosto',
                '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro'
            ];
            $diaHoje  = date('d');
            $mesHoje  = $mesesPt[date('m')] ?? date('m');
            $anoHoje  = date('Y');
            $anoOs    = !empty($fields['date']) ? date('Y', strtotime((string)$fields['date'])) : $anoHoje;
            $dataExt  = "Feira de Santana, {$diaHoje} de {$mesHoje} de {$anoHoje}";

            $equipNomes = [];
            $equipDocs  = [];
            foreach ($linkedAssets as $la) {
                $equipNomes[] = $la['type'] . ' ' . $la['name'];
                if ($la['details'] !== '-') {
                    $equipDocs[] = $la['details'];
                }
            }

            if (!empty($equipNomes)) {
                $equipStr = implode(' / ', $equipNomes);
            } else {
                // 1. Tenta extrair linha explícita "Equipamento: ..." da descrição
                $rawDescText = trim(strip_tags(html_entity_decode((string)($fields['content'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $equipStr = '';

                if (preg_match('/^(?:Equipamento|Dispositivo|Aparelho)\s*:\s*([^\r\n]+)/im', $rawDescText, $mEquip)) {
                    $valEquip = trim($mEquip[1]);
                    if ($valEquip !== '' && $valEquip !== '-') {
                        $equipStr = $valEquip;
                    }
		}

                // 2. Busca palavras-chave APENAS no título e na categoria (evita falso positivo com o campo "Telefone:" da descrição)
                if ($equipStr === '') {
                    $searchText = mb_strtolower(
                        ($fields['name'] ?? '') . ' ' . $categoryName,
                        'UTF-8'
                    );

                    $keywords = [
                        'Notebook'        => ['notebook', 'laptop', 'ultrabook', 'macbook'],
                        'Desktop'         => ['desktop', 'computador', 'gabinete', 'cpu', 'micro', 'microcomputador', 'all in one', 'all-in-one', 'pc'],
                        'Impressora'      => ['impressora', 'multifuncional', 'laserjet', 'ecotank', 'epson', 'brother', 'hp laser', 'ricoh', 'kyocera'],
                        'Monitor'         => ['monitor', 'tela'],
                        'Nobreak'         => ['nobreak', 'no-break', 'ups'],
                        'Estabilizador'   => ['estabilizador', 'modulo isolador', 'módulo isolador'],
                        'Scanner'         => ['scanner'],
                        'Switch / Rede'   => ['switch', 'roteador', 'access point', 'mikrotik', 'ubiquiti', 'unifi'],
                        'Telefone / VoIP' => ['ramal', 'voip', 'aparelho telefonico', 'aparelho telefônico', 'telefone ip'],
                    ];

                    $detected = [];
                    foreach ($keywords as $label => $terms) {
                        foreach ($terms as $term) {
                            // \b exige palavra inteira (evita que "pc" dê match em "opção", por exemplo)
                            if (preg_match('/\b' . preg_quote($term, '/') . '\b/u', $searchText)) {
                                $detected[] = $label;
                                break;
                            }
                        }
                    }

                    if (!empty($detected)) {
                        $equipStr = implode(' / ', array_unique($detected));
                    } else {
                        // 3. Último recurso: mantém o título do chamado
                        $equipStr = (string)($fields['name'] ?? '');
                    }
                }

            }

            $patSerStr = !empty($equipDocs) ? implode(' / ', $equipDocs) : '-';

            header('Content-Type: text/html; charset=utf-8');
            ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Liberação de Equipamento - OS <?php echo $id . ' / ' . $anoOs; ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #eef2f6;
            color: #000;
            margin: 0;
            padding: 0;
            font-size: 12.5px;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #172554;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .toolbar-opts { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; font-size: 12px; }
        .toolbar-opts label { cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
        .btn {
            border: none; border-radius: 6px; padding: 7px 14px; font-size: 12.5px;
            font-weight: 600; cursor: pointer; text-decoration: none; color: #fff;
        }
        .btn-print { background: #2563eb; }
        .btn-close { background: #475569; }
        .sheet {
            max-width: 210mm;
            margin: 20px auto;
            background: #fff;
            padding: 12mm 14mm;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        .rel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .rel-title {
            font-size: 16px;
            font-weight: 700;
            text-decoration: underline;
            text-align: center;
            flex: 1;
        }
        .rel-logo { max-height: 46px; width: auto; }
        .rel-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .rel-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: top;
            font-size: 12px;
        }
        .rel-lbl {
            width: 24%;
            background: #f1f5f9;
            font-weight: 600;
        }
        .rel-val { width: 76%; }
        .rel-val[contenteditable="true"]:hover { background: #eff6ff; outline: 1px dashed #2563eb; }
        .sit-line { margin: 2px 0; }
        .rel-info {
            font-size: 11px;
            line-height: 1.4;
            margin: 8px 0 18px 0;
            color: #111;
        }
        .rel-date {
            text-align: center;
            font-size: 12px;
            margin-bottom: 22px;
        }
        .rel-sign {
            width: 58%;
            margin: 0 auto;
            border-top: 1px solid #000;
            text-align: center;
            padding-top: 4px;
            font-size: 12px;
        }
        .cut-line {
            margin-top: 14px;
            border-top: 1px dashed #64748b;
            text-align: center;
            font-size: 10px;
            color: #64748b;
            padding-top: 3px;
        }
        @media print {
            @page { size: A4 portrait; margin: 6mm 8mm; }
            body { background: #fff; }
            .toolbar { display: none !important; }
	    .sheet { margin: 0; padding: 0; max-width: 100%; box-shadow: none; }
	    #release-copy-2 { margin-top: 12px !important; }	
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-opts">
            <strong>Situacao:</strong>
            <label><input type="radio" name="sit_opt" value="bom" checked> Bom para o uso</label>
            <label><input type="radio" name="sit_opt" value="peca"> Aguardando peça</label>
	    <label><input type="radio" name="sit_opt" value="sem"> Devolvendo sem solução</label>
            <label><input type="radio" name="sit_opt" value="desc"> Descontinuar</label>
            <label style="margin-left: 8px; padding-left: 10px; border-left: 1px solid rgba(255,255,255,0.3);">
                <input type="checkbox" id="opt-two-copies" checked> <strong>2 vias na mesma folha</strong>
            </label>
            <span style="opacity:0.75;">(Dica: clique nos campos da tabela para editar antes de imprimir)</span>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-print" onclick="window.print()">Imprimir Canhoto</button>
            <button type="button" class="btn btn-close" onclick="window.close()">Fechar</button>
        </div>
    </div>

    <div class="sheet">
	<div id="release-copy-1">
        <div class="rel-header">
            <div style="width: 110px;"></div>
            <div class="rel-title">LIBERA&Ccedil;&Atilde;O DE EQUIPAMENTO</div>
            <div style="width: 110px; text-align: right;">
                <?php if ($logoSrc !== '') { ?>
                    <img src="<?php echo $logoSrc; ?>" alt="Logo" class="rel-logo">
                <?php } ?>
            </div>
        </div>

        <table class="rel-table">
            <tr>
                <td class="rel-lbl">Cliente:</td>
                <td class="rel-val" contenteditable="true"><?php echo htmlspecialchars((string)$entityName, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr>
                <td class="rel-lbl">Equipamento:</td>
                <td class="rel-val" contenteditable="true"><?php echo htmlspecialchars($equipStr, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr>
                <td class="rel-lbl">Patrim&ocirc;nio / Serial:</td>
                <td class="rel-val" contenteditable="true"><?php echo htmlspecialchars($patSerStr, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr>
                <td class="rel-lbl">Ordem de servi&ccedil;o:</td>
                <td class="rel-val" contenteditable="true"><?php echo $id . ' / ' . $anoOs; ?></td>
            </tr>
            <tr>
                <td class="rel-lbl">Situa&ccedil;&atilde;o:</td>
                <td class="rel-val">
                    <div class="sit-line" id="sit-bom">( x ) Bom para o uso</div>
                    <div class="sit-line" id="sit-peca">( &nbsp; ) Aguardando pe&ccedil;a</div>
		    <div class="sit-line" id="sit-sem">( &nbsp; ) Devolvendo sem a solu&ccedil;&atilde;o do problema</div>
                    <div class="sit-line" id="sit-desc">( &nbsp; ) Descontinuar</div>
                </td>
            </tr>
        </table>

        <div class="rel-info">
            Para mais informa&ccedil;&otilde;es deste chamado, acesse <u>chamados.softwaredata.com.br</u>.<br>
            Caso ainda n&atilde;o possua seu login, por gentileza entrar em contato com a nossa central, atrav&eacute;s do Tel./WhatsApp (75) 3623-5617 ou <u>softwaredata@softwaredata.com.br</u>.
        </div>

        <div class="rel-date" contenteditable="true"><?php echo htmlspecialchars($dataExt, ENT_QUOTES, 'UTF-8'); ?></div>

        <div class="rel-sign">Respons&aacute;vel / RG</div>

	<div class="cut-line">&#9986; - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -</div>
	</div>
	<div id="release-copy-2" style="margin-top: 18px;"></div>
    </div>

    <script>
    (function () {
        var copy1 = document.getElementById('release-copy-1');
        var copy2 = document.getElementById('release-copy-2');
        var twoCb = document.getElementById('opt-two-copies');

        function syncCopies() {
            if (!twoCb || !copy2) return;
            if (twoCb.checked) {
                copy2.innerHTML = copy1.innerHTML;
            } else {
                copy2.innerHTML = '';
            }
        }

        document.querySelectorAll('input[name="sit_opt"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                document.getElementById('sit-bom').innerHTML  = (this.value === 'bom'  ? '( x )' : '( &nbsp; )') + ' Bom para o uso';
                document.getElementById('sit-peca').innerHTML = (this.value === 'peca' ? '( x )' : '( &nbsp; )') + ' Aguardando pe&ccedil;a';
		document.getElementById('sit-sem').innerHTML  = (this.value === 'sem'  ? '( x )' : '( &nbsp; )') + ' Devolvendo sem a solu&ccedil;&atilde;o do problema';
		document.getElementById('sit-desc').innerHTML = (this.value === 'desc' ? '( x )' : '( &nbsp; )') + ' Descontinuar';
                syncCopies();
            });
        });

        if (twoCb) {
            twoCb.addEventListener('change', syncCopies);
        }
        if (copy1) {
            copy1.addEventListener('input', syncCopies);
	}
	// Gera a segunda via imediatamente ao abrir a pagina
	syncCopies();
    })();
    </script>

</body>
</html>
            <?php
            return;
        }

        header('Content-Type: text/html; charset=utf-8');
        ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $docHeading; ?> - Chamado #<?php echo $id; ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #eef2f6;
            color: #0f172a;
            margin: 0;
            padding: 0;
            font-size: 13px;
            line-height: 1.5;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #172554;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.18);
        }
        .toolbar-options {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            font-size: 12px;
        }
        .toolbar-options label {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            user-select: none;
        }
        .btn-group { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn {
            border: none;
            border-radius: 6px;
            padding: 7px 14px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-switch { background: #1e40af; color: #fff; border: 1px solid #60a5fa; }
        .btn-switch:hover { background: #1d4ed8; }
        .btn-print { background: #2563eb; color: #fff; }
        .btn-print:hover { background: #1d4ed8; }
        .btn-close { background: #475569; color: #fff; }
        .btn-close:hover { background: #334155; }

        .sheet {
            max-width: 210mm;
            margin: 20px auto;
            background: #fff;
            padding: 14mm 16mm;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2.5px solid <?php echo $accentColor; ?>;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .doc-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .doc-logo {
            max-height: 54px;
            width: auto;
        }
        .doc-kicker {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.6px;
            color: <?php echo $accentColor; ?>;
            margin-bottom: 3px;
        }
        .doc-title { font-size: 19px; font-weight: 700; color: #0f172a; margin: 0 0 4px 0; }
        .doc-sub { font-size: 12px; color: #475569; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            background: <?php echo $badgeBg; ?>;
            color: <?php echo $badgeColor; ?>;
            border: 1px solid #93c5fd;
        }
        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: <?php echo $accentColor; ?>;
            border-bottom: 1.5px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 16px 0 10px 0;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px 14px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
        }
        .meta-item { font-size: 12px; }
        .meta-label { font-weight: 700; color: #334155; display: block; font-size: 11px; }
        .meta-val { color: #0f172a; word-break: break-word; }

        .asset-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .asset-table th, .asset-table td {
            border: 1px solid #94a3b8;
            padding: 6px 8px;
            text-align: left;
        }
        .asset-table th { background: #eff6ff; color: #1e3a8a; font-weight: 700; }

        .desc-box {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px;
            overflow-wrap: break-word;
        }
        .desc-box img, .tl-body img {
            max-width: 100% !important;
            height: auto !important;
            border-radius: 4px;
            margin: 6px 0;
        }
        .desc-box table, .tl-body table {
            max-width: 100% !important;
            border-collapse: collapse;
        }

        .pickup-note {
            margin-top: 14px;
            background: #eff6ff;
            border: 1px solid #93c5fd;
            border-left: 4px solid #1e3a8a;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 12px;
            color: #1e3a8a;
            font-weight: 500;
        }
        .manual-notes {
            margin-top: 12px;
            border: 1px dashed #64748b;
            border-radius: 6px;
            padding: 10px 12px;
            min-height: 68px;
            font-size: 11.5px;
            color: #334155;
        }

        .tl-item {
            border: 1px solid #cbd5e1;
            border-left: 4px solid #2563eb;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 8px;
            background: #fff;
        }
        .tl-item.is-task { border-left-color: #1e3a8a; background: #f8fafc; }
        .tl-item.is-solution { border-left-color: #0284c7; background: #f0f9ff; }
        .tl-item.is-private { border-left-style: dashed; border-left-color: #334155; }
        .tl-head {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #334155;
            margin-bottom: 4px;
            font-weight: 700;
        }
        .tl-body { font-size: 12.5px; overflow-wrap: break-word; }

        .sign-single {
            margin-top: 34px;
            display: flex;
            justify-content: center;
            padding-top: 12px;
        }
        .sign-single .sign-line { width: 65%; }
        .sign-dual {
            margin-top: 30px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding-top: 12px;
        }
        .sign-line {
            border-top: 1.5px solid #1e293b;
            text-align: center;
            padding-top: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
        }
        .doc-footer {
            margin-top: 20px;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            color: #475569;
        }

        .hide-followups .is-followup { display: none !important; }
        .hide-tasks .is-task { display: none !important; }
        .hide-solutions .is-solution { display: none !important; }
        .hide-private .is-private { display: none !important; }
	.hide-attachments .attachments-section { display: none !important; }
        .hide-signatures .sign-dual { display: none !important; }


        @media print {
            @page { size: A4 portrait; margin: 10mm; }
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0;
                padding: 0;
                max-width: 100%;
                box-shadow: none;
                border-radius: 0;
            }
            .tl-item, .meta-grid, .sign-single, .sign-dual, .pickup-note { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-options">
            <strong>Modo: <?php echo $isPickup ? 'Recolhimento' : 'Copia Completa'; ?></strong>
            <?php if (!$isPickup) { ?>
                <label><input type="checkbox" id="opt-show-followups" checked> Acompanhamentos</label>
                <label><input type="checkbox" id="opt-show-tasks" checked> Tarefas</label>
                <label><input type="checkbox" id="opt-show-solutions" checked> Solucao</label>
                <label><input type="checkbox" id="opt-show-attachments" checked> Anexos</label>
		<label><input type="checkbox" id="opt-hide-private"> Ocultar privados</label>
                <label><input type="checkbox" id="opt-show-signatures"> Assinaturas</label>
            <?php } ?>
        </div>
        <div class="btn-group">
            <a href="<?php echo $switchModeUrl; ?>" class="btn btn-switch"><?php echo $switchModeLabel; ?></a>
            <button type="button" class="btn btn-print" onclick="window.print()">Imprimir / Salvar PDF</button>
            <button type="button" class="btn btn-close" onclick="window.close()">Fechar</button>
        </div>
    </div>

    <div class="sheet<?php echo !$isPickup ? ' hide-signatures' : ''; ?>" id="print-sheet">
        <div class="doc-header">
            <div class="doc-header-left">
                <?php if ($logoSrc !== '') { ?>
                    <img src="<?php echo $logoSrc; ?>" alt="Logo" class="doc-logo">
                <?php } ?>
                <div>
                    <div class="doc-kicker"><?php echo $docHeading; ?></div>
                    <h1 class="doc-title">Chamado #<?php echo $id; ?> &mdash; <?php echo $title; ?></h1>
                    <div class="doc-sub"><?php echo htmlspecialchars((string)$entityName, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </div>
            <div>
                <span class="badge"><?php echo $statusLabel; ?></span>
            </div>
        </div>

        <div class="section-title">Dados do Chamado e Local</div>
        <div class="meta-grid">
            <div class="meta-item"><span class="meta-label">Tipo</span><span class="meta-val"><?php echo $typeLabel; ?></span></div>
            <div class="meta-item"><span class="meta-label">Categoria</span><span class="meta-val"><?php echo htmlspecialchars((string)$categoryName, ENT_QUOTES, 'UTF-8'); ?></span></div>
            <div class="meta-item"><span class="meta-label">Localização / Setor</span><span class="meta-val"><?php echo htmlspecialchars((string)$locationName, ENT_QUOTES, 'UTF-8'); ?></span></div>

            <div class="meta-item"><span class="meta-label">Data de Abertura</span><span class="meta-val"><?php echo $openDate; ?></span></div>
            <div class="meta-item"><span class="meta-label">Requerente / Responsável</span><span class="meta-val"><?php echo $reqStr; ?></span></div>
            <div class="meta-item"><span class="meta-label">Tecnico Responsável</span><span class="meta-val"><?php echo $techStr; ?></span></div>

	    <?php if (!$isPickup) { ?>
		<!--
                <div class="meta-item"><span class="meta-label">Prioridade</span><span class="meta-val"><?php echo $priorityName; ?></span></div>
		<div class="meta-item"><span class="meta-label">Prazo (SLA)</span><span class="meta-val"><?php echo $dueDate; ?></span></div>
		-->
                <div class="meta-item"><span class="meta-label">Data de Solucao</span><span class="meta-val"><?php echo $solveDate; ?></span></div>
            <?php } ?>
        </div>

        <?php if (!empty($linkedAssets)) { ?>
            <div class="section-title">Equipamento(s) Vinculado(s) ao Chamado</div>
            <table class="asset-table">
                <thead>
                    <tr>
                        <th style="width: 22%;">Tipo</th>
                        <th style="width: 38%;">Identificacao / Modelo</th>
                        <th style="width: 40%;">Serie / Patrimonio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($linkedAssets as $asset) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)$asset['type'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><strong><?php echo htmlspecialchars((string)$asset['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td><?php echo htmlspecialchars((string)$asset['details'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>

        <div class="section-title"><?php echo $isPickup ? 'Defeito Relatado / Motivo do Recolhimento' : 'Descrição da Solicitação'; ?></div>
        <div class="desc-box">
            <?php echo $cleanDesc !== '' ? $cleanDesc : '<em style="color:#475569;">Sem descrição informada.</em>'; ?>
        </div>

        <?php $ticketAtts = $attachmentsByParent['Ticket'][$id] ?? []; ?>
        <?php if (!empty($ticketAtts)) { ?>
            <div class="attachments-section" style="margin-top: 10px;">
                <?php echo self::renderInlineAttachments($ticketAtts); ?>
            </div>
        <?php } ?>
        <?php if ($isPickup) { ?>
            <?php if (!empty($timeline)) { ?>
                <div class="section-title">Registro de Recolhimento / Tarefas</div>
                <?php foreach ($timeline as $item) { ?>
                    <?php
                    $dtFmt     = !empty($item['date']) ? Html::convDateTime((string)$item['date']) : '';
                    $authorFmt = htmlspecialchars((string)$item['author'], ENT_QUOTES, 'UTF-8');
                    $bodyHtml  = self::cleanHtmlContent((string)$item['content']);
                    $itemAtts  = $attachmentsByParent[$item['itemtype'] ?? ''][$item['id'] ?? 0] ?? [];
                    ?>
                    <div class="tl-item is-task">
                        <div class="tl-head">
                            <span>Tarefa &bull; <?php echo $authorFmt; ?></span>
                            <span><?php echo $dtFmt; ?></span>
                        </div>
                        <div class="tl-body"><?php echo $bodyHtml; ?></div>
                        <?php if (!empty($itemAtts)) { ?>
                            <div class="attachments-section" style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #cbd5e1;">
                                <?php echo self::renderInlineAttachments($itemAtts); ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } ?>

            <div class="manual-notes">
                <strong>Observações / Estado Físico e Acessórios Recolhidos (cabos, fontes, toners, etc.):</strong>
            </div>

            <div class="pickup-note">
                Declaro estar ciente do recolhimento do(s) equipamento(s) acima descrito(s) pela equipe técnica de TI.
            </div>

            <div class="sign-single">
                <div class="sign-line">
                    Assinatura e Carimbo / Matrícula do Responsável no Local
                </div>
            </div>
        <?php } else { ?>
            <?php if (!empty($timeline)) { ?>
                <div class="section-title">Histórico de Atendimento (Acompanhamentos, Tarefas e Solução)</div>
                <?php foreach ($timeline as $item) { ?>
                    <?php
                    $kind      = $item['kind'];
                    $cls       = 'is-followup';
                    $kindLabel = 'Acompanhamento';
                    if ($kind === 'task') {
                        $cls       = 'is-task';
                        $mins      = (int)round(((int)$item['duration']) / 60);
                        $kindLabel = $mins > 0 ? "Tarefa ({$mins} min)" : 'Tarefa';
                    } elseif ($kind === 'solution') {
                        $cls       = 'is-solution';
                        $kindLabel = 'Solucao';
                    }
                    if (!empty($item['is_private'])) {
                        $cls      .= ' is-private';
                        $kindLabel .= ' [Privado]';
                    }
                    $dtFmt     = !empty($item['date']) ? Html::convDateTime((string)$item['date']) : '';
                    $authorFmt = htmlspecialchars((string)$item['author'], ENT_QUOTES, 'UTF-8');
                    $bodyHtml  = self::cleanHtmlContent((string)$item['content']);
                    $itemAtts  = $attachmentsByParent[$item['itemtype'] ?? ''][$item['id'] ?? 0] ?? [];
                    ?>
                    <div class="tl-item <?php echo $cls; ?>">
                        <div class="tl-head">
                            <span><?php echo $kindLabel; ?> &bull; <?php echo $authorFmt; ?></span>
                            <span><?php echo $dtFmt; ?></span>
                        </div>
                        <div class="tl-body"><?php echo $bodyHtml; ?></div>
                        <?php if (!empty($itemAtts)) { ?>
                            <div class="attachments-section" style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed #cbd5e1;">
                                <?php echo self::renderInlineAttachments($itemAtts); ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } ?>

            <div class="sign-dual">
                <div class="sign-line">Assinatura do Técnico Responsável</div>
                <div class="sign-line">Assinatura / Ciência na entrega ao usuário</div>
            </div>
        <?php } ?>

        <div class="doc-footer">
            <span>GLPI &bull; Chamado #<?php echo $id; ?> (<?php echo $isPickup ? 'Recolhimento' : 'Atendimento Completo'; ?>)</span>
            <span>Emitido em <?php echo $printedAt; ?></span>
        </div>
    </div>

    <script>
    (function () {
        var sheet   = document.getElementById('print-sheet');
        var showFup = document.getElementById('opt-show-followups');
        var showTsk = document.getElementById('opt-show-tasks');
        var showSol = document.getElementById('opt-show-solutions');
        var showAtt = document.getElementById('opt-show-attachments');
        var hidePrv = document.getElementById('opt-hide-private');
        var showSig = document.getElementById('opt-show-signatures');
        if (showFup) showFup.addEventListener('change', function () { sheet.classList.toggle('hide-followups', !this.checked); });
        if (showTsk) showTsk.addEventListener('change', function () { sheet.classList.toggle('hide-tasks', !this.checked); });
        if (showSol) showSol.addEventListener('change', function () { sheet.classList.toggle('hide-solutions', !this.checked); });
        if (showAtt) showAtt.addEventListener('change', function () { sheet.classList.toggle('hide-attachments', !this.checked); });
	if (hidePrv) hidePrv.addEventListener('change', function () { sheet.classList.toggle('hide-private', this.checked); });
        if (showSig) showSig.addEventListener('change', function () { sheet.classList.toggle('hide-signatures', !this.checked); });
    })();
    </script>
</body>
</html>
        <?php
    }

    private static function getUserName(int $userId): string {
        if ($userId <= 0) {
            return 'Sistema';
        }
        $user = new User();
        if ($user->getFromDB($userId)) {
            $full = trim(($user->fields['firstname'] ?? '') . ' ' . ($user->fields['realname'] ?? ''));
            return $full !== '' ? $full : (string)($user->fields['name'] ?? 'Usuario');
        }
        return 'Usuario #' . $userId;
    }

    private static function cleanHtmlContent(string $raw): string {
        if ($raw === '') {
            return '';
        }
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $allowed = '<p><br><b><strong><i><em><u><ul><ol><li><table><thead><tbody><tr><th><td><img><div><span><h1><h2><h3><h4><pre><code><blockquote><hr><a>';
        $clean   = strip_tags($decoded, $allowed);
        $clean   = preg_replace('/\s(on\w+|style)\s*=\s*(["\']).*?\2/is', '', $clean);

        // Encurta o texto visivel de links <a> muito longos, mantendo o href clicavel
        $clean = preg_replace_callback(
            '/<a\b([^>]*?)>(.*?)<\/a>/is',
            static function (array $m): string {
                $attrs = $m[1];
                $inner = trim(strip_tags($m[2]));
                if (mb_strlen($inner) > 45 && preg_match('/^https?:\/\//i', $inner)) {
                    $host  = parse_url($inner, PHP_URL_HOST) ?: '';
                    $host  = preg_replace('/^www\./i', '', $host);
                    $short = $host !== '' ? ($host . '/...') : (mb_substr($inner, 0, 42) . '...');
                    return '<a' . $attrs . ' style="word-break: break-all; color: #1d4ed8;">' . htmlspecialchars($short, ENT_QUOTES, 'UTF-8') . '</a>';
                }
                return '<a' . $attrs . ' style="word-break: break-word; color: #1d4ed8;">' . $m[2] . '</a>';
            },
            (string)$clean
        );

        // Encurta tambem URLs gigantes coladas como texto puro (fora de tags HTML)
        $clean = preg_replace_callback(
            '/(?<!["\'=>])(https?:\/\/[^\s<>"\']+)/i',
            static function (array $m): string {
                $url = $m[1];
                if (mb_strlen($url) <= 45) {
                    return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" style="color: #1d4ed8;">' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '</a>';
                }
                $host  = parse_url($url, PHP_URL_HOST) ?: '';
                $host  = preg_replace('/^www\./i', '', $host);
                $short = $host !== '' ? ($host . '/...') : (mb_substr($url, 0, 42) . '...');
                return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" style="color: #1d4ed8;">' . htmlspecialchars($short, ENT_QUOTES, 'UTF-8') . '</a>';
            },
            (string)$clean
        );

        return trim((string)$clean);
    }
    

    private static function renderInlineAttachments(array $atts): string {
        $html = '<div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-start;">';
        foreach ($atts as $att) {
            $title     = $att['name'] !== '' ? $att['name'] : $att['filename'];
            $safeTitle = htmlspecialchars((string)$title, ENT_QUOTES, 'UTF-8');
            $safeUrl   = htmlspecialchars((string)$att['url'], ENT_QUOTES, 'UTF-8');
            if (!empty($att['is_image'])) {
                $html .= '<div style="border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px; background: #fff; max-width: 240px;">';
                $html .= '<a href="' . $safeUrl . '" target="_blank"><img src="' . $safeUrl . '" alt="' . $safeTitle . '" style="max-height: 130px; max-width: 100%; display: block; border-radius: 4px;"></a>';
                $html .= '<div style="font-size: 10.5px; color: #334155; margin-top: 4px; word-break: break-word;">' . $safeTitle . '</div>';
                $html .= '</div>';
            } else {
                $html .= '<a href="' . $safeUrl . '" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border: 1px solid #94a3b8; border-radius: 6px; background: #f8fafc; color: #1e3a8a; font-size: 11.5px; font-weight: 600; text-decoration: none;">';
                $html .= '&#128206; ' . $safeTitle;
                $html .= '</a>';
            }
        }
        $html .= '</div>';
        return $html;
    }
}

