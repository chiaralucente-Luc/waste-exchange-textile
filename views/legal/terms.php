<?php
$content = (function() use ($version, $last_updated, $app_url) { ob_start(); ?>
<article class="legal-page" aria-labelledby="tos-title">
    <h1 id="tos-title">Termini di Servizio</h1>
    <p><small>Versione <?= e($version) ?> — Ultimo aggiornamento: <?= e($last_updated) ?></small></p>

    <h2>1. Definizioni</h2>
    <p>Ai fini dei presenti Termini di Servizio (di seguito "<strong>Termini</strong>"):</p>
    <ul>
        <li><strong>Piattaforma</strong>: il servizio digitale "Waste Exchange Textile", accessibile su <code><?= e($app_url) ?></code>.</li>
        <li><strong>Gestore</strong>: il soggetto giuridico che opera la Piattaforma.</li>
        <li><strong>Azienda</strong>: persona giuridica registrata sulla Piattaforma, identificata da Partita IVA italiana.</li>
        <li><strong>Materiale</strong>: scarto tessile industriale non pericoloso oggetto di pubblicazione.</li>
        <li><strong>Pubblicazione</strong>: annuncio relativo a un Materiale inserito da un'Azienda.</li>
        <li><strong>Richiesta di Contatto</strong>: manifestazione di interesse trasmessa tra Aziende.</li>
    </ul>

    <h2>2. Natura del servizio</h2>
    <p>La Piattaforma fornisce un servizio di <strong>discovery e facilitazione del contatto</strong> tra aziende del distretto tessile toscano (Prato–Empoli) interessate allo scambio di scarti tessili non pericolosi destinati al riuso. La Piattaforma opera esclusivamente come <strong>strumento informativo</strong>.</p>

    <p><strong>La Piattaforma NON:</strong></p>
    <ul>
        <li>gestisce, intermedia, conclude o garantisce <strong>transazioni</strong> commerciali tra le Aziende;</li>
        <li>elabora, riceve o trasferisce <strong>pagamenti</strong>, depositi, cauzioni o corrispettivi di alcun tipo;</li>
        <li>organizza, eroga o garantisce <strong>servizi di trasporto</strong>, logistica, ritiro o consegna dei Materiali;</li>
        <li>certifica la natura, composizione, qualità, sicurezza, valore commerciale, classificazione CER o conformità End-of-Waste dei Materiali;</li>
        <li>verifica, attesta o certifica il rispetto della normativa ambientale, dei rifiuti (D.Lgs. 152/2006 ss.mm.ii.), del Regolamento UE 1013/2006 o di qualsiasi altra disciplina applicabile ai Materiali pubblicati;</li>
        <li>fornisce consulenza legale, fiscale, tecnica o normativa relativa allo scambio di Materiali;</li>
        <li>assume la qualifica di intermediario, commerciante o gestore di rifiuti ai sensi dell'art. 183 D.Lgs. 152/2006.</li>
    </ul>
    <p>Le trattative, gli accordi, i contratti, il trasporto, la documentazione amministrativa e ogni adempimento normativo sono <strong>esclusiva responsabilità delle Aziende</strong>, che li gestiscono <strong>al di fuori della Piattaforma</strong>.</p>

    <h2>3. Registrazione e account</h2>
    <p>La registrazione è riservata a soggetti giuridici. L'Azienda registrante dichiara, sotto la propria esclusiva responsabilità:</p>
    <ul>
        <li>di essere titolare di Partita IVA italiana valida;</li>
        <li>di essere autorizzata a rappresentare l'Azienda dichiarata;</li>
        <li>di operare nel settore tessile o affine;</li>
        <li>che i dati forniti sono veritieri, completi e aggiornati.</li>
    </ul>
    <p>L'attivazione dell'account è subordinata a <strong>verifica manuale</strong> da parte del Gestore. Il Gestore si riserva il diritto di rifiutare la registrazione o sospendere l'account, in via cautelare o definitiva, in caso di violazione dei presenti Termini o di sospetto di violazione di legge.</p>
    <p>Le credenziali di accesso (email + password) sono personali e devono essere custodite con la massima diligenza. L'Azienda è responsabile di ogni attività svolta tramite il proprio account.</p>

    <h2>4. Obblighi dell'Azienda — classificazione dei Materiali</h2>
    <p>Per ogni Pubblicazione, l'Azienda <strong>garantisce e dichiara sotto la propria esclusiva responsabilità</strong>:</p>
    <ul>
        <li>che il Materiale è <strong>tessile, non pericoloso</strong> ai sensi degli Allegati D e I alla Parte IV del D.Lgs. 152/2006;</li>
        <li>di aver effettuato la corretta <strong>classificazione del Materiale</strong> (codice CER, qualifica giuridica come rifiuto, sottoprodotto, materia prima secondaria o End-of-Waste);</li>
        <li>di essere in possesso di tutte le <strong>autorizzazioni amministrative</strong> necessarie alla detenzione, deposito, trasferimento e scambio del Materiale;</li>
        <li>che le informazioni pubblicate (quantità, composizione, condizioni, area geografica) sono <strong>esatte e non fuorvianti</strong>;</li>
        <li>di non utilizzare la Piattaforma per pubblicizzare materiali <strong>vietati</strong>: rifiuti pericolosi, sostanze chimiche soggette a regolamentazione REACH, materiali contaminati, sostanze tossiche, materiali soggetti a regolamenti europei sul trasporto transfrontaliero (Reg. UE 1013/2006).</li>
    </ul>
    <p>L'Azienda manleva e tiene indenne il Gestore da ogni pretesa, richiesta, sanzione o danno derivante dalla violazione dei presenti obblighi.</p>

    <h2>5. Richiesta di Contatto e trattative</h2>
    <p>La Richiesta di Contatto è una <strong>manifestazione di interesse</strong> e <strong>non costituisce</strong>, di per sé, proposta contrattuale, accettazione o impegno vincolante. Ogni successiva trattativa, accordo, contratto, fatturazione, trasporto e scambio fisico del Materiale avviene <strong>direttamente tra le Aziende, al di fuori della Piattaforma</strong>. Il Gestore non è parte degli accordi conclusi e non garantisce in alcun modo la fattibilità, opportunità, conformità o esito della trattativa.</p>

    <h2>6. Moderazione e sospensione</h2>
    <p>Le Pubblicazioni sono soggette a moderazione manuale prima della messa online. Il Gestore può sospendere, modificare, archiviare o rimuovere qualsiasi Pubblicazione, in qualsiasi momento e senza preavviso, qualora ritenga, anche su segnalazione di altri utenti, che:</p>
    <ul>
        <li>il contenuto sia non conforme ai presenti Termini;</li>
        <li>vi sia sospetto di violazione di legge;</li>
        <li>il Materiale risulti pericoloso, non classificato o di provenienza dubbia;</li>
        <li>le informazioni siano false o ingannevoli.</li>
    </ul>
    <p>La sospensione cautelare non costituisce ammissione di responsabilità del Gestore né rinuncia ad alcun diritto.</p>

    <h2>7. Proprietà intellettuale</h2>
    <p>Il software, il design, i contenuti editoriali, i marchi e i loghi della Piattaforma sono di esclusiva proprietà del Gestore o dei rispettivi titolari. È vietata ogni riproduzione, distribuzione o uso non autorizzato. I contenuti pubblicati dalle Aziende restano di proprietà dell'Azienda, che concede al Gestore una licenza non esclusiva, gratuita e revocabile per la visualizzazione sulla Piattaforma per la durata della Pubblicazione.</p>

    <h2>8. Limitazione di responsabilità</h2>
    <p>Nei limiti consentiti dalla legge, il Gestore <strong>esclude espressamente</strong> qualsiasi responsabilità per:</p>
    <ul>
        <li>la veridicità, correttezza, completezza o legalità delle Pubblicazioni;</li>
        <li>l'esito, la conformità o la regolarità delle trattative tra Aziende;</li>
        <li>danni diretti, indiretti, consequenziali, perdita di profitto, di clientela o di opportunità commerciali;</li>
        <li>interruzioni del servizio, indisponibilità tecnica, perdita di dati causata da eventi al di fuori del controllo del Gestore;</li>
        <li>violazioni della normativa ambientale, fiscale o amministrativa commesse dalle Aziende.</li>
    </ul>
    <p>La Piattaforma è fornita "<strong>as-is</strong>", senza garanzie esplicite o implicite di idoneità a uno scopo specifico, ininterrotta disponibilità o assenza di errori.</p>

    <h2>9. Recesso e cancellazione</h2>
    <p>L'Azienda può richiedere la cancellazione del proprio account in qualsiasi momento dall'area "Account → Cancella account". L'eliminazione comporta l'anonimizzazione dei dati personali ai sensi dell'art. 17 GDPR, fatta salva la conservazione di registri necessari per obblighi legali o difensivi.</p>

    <h2>10. Modifiche ai Termini</h2>
    <p>Il Gestore può modificare i presenti Termini in qualsiasi momento. Le modifiche sostanziali saranno comunicate via email all'indirizzo aziendale registrato e/o pubblicate sulla Piattaforma. L'uso continuato del servizio dopo la pubblicazione delle modifiche costituisce accettazione delle nuove condizioni.</p>

    <h2>11. Legge applicabile e foro competente</h2>
    <p>I presenti Termini sono regolati dalla <strong>legge italiana</strong>. Per ogni controversia derivante dai presenti Termini o dall'uso della Piattaforma è competente in via esclusiva il <strong>Foro di Firenze</strong>, fatti salvi i fori inderogabili di legge a tutela dei consumatori (laddove applicabili).</p>

    <h2>12. Contatti</h2>
    <p>Per richieste, segnalazioni o reclami:</p>
    <ul>
        <li>Email: <a href="mailto:supporto@wasteexchangetextile.it">supporto@wasteexchangetextile.it</a></li>
        <li>Modulo segnalazione: dalla scheda di ogni Materiale, sezione "Segnala questo materiale".</li>
    </ul>

    <p><a href="/registrazione" class="btn btn-primary">Torna alla registrazione</a></p>
</article>
<?php return ob_get_clean(); })();
include __DIR__ . '/../layouts/app.php';
