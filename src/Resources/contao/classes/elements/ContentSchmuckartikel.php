<?php

/**
 * @package   Besslich-Schmuck
 * @author    Peter Broghammer
 * @license   LGPL
 * @copyright Peter Broghammer
 */
 
/**
 * Da die Klasse von \Contao\ContentElement erbt muss sie eine Methode mit dem Namen compile implementieren. 
 * Diese ist für die Ausgabe zuständig. 
 * Ich splitte an dieser Stelle immer in zwei Methoden auf, eine für die Backend- und eine für die Frontend-Ausgabe. 
 * Die Methode genBeOutput ist für die Ausgabe im Backend zuständig. 
 * Es interessiert aber mehr die Methode genFeOutput. 
 * Diese erstellt die Ausgabe für das Frontend. 
 * Die Eigenschaften werden von Contao als serialisiertes Array gespeichert. 
 * In Zeile 60 werden sie deshalb deserialisiert, damit wir sie nutzen können. 
 * Wir speichern das Array in $this->Template->arrProperties und haben dann im Template über $this->arrProperties zugriff darauf.
 */
 
namespace Pbdkn\ContaoBesslichschmuck\Resources\contao\classes\elements;

use Contao\System;
use Pbdkn\ContaoBesslichschmuck\Resources\contao\classes\GC_Helper;
use Pbdkn\ContaoBesslichschmuck\Util\BesslichUtil;
use Pbdkn\ContaoBesslichschmuck\Util\CgiUtil;
use Markocupic\GalleryCreatorBundle\Model\GalleryCreatorAlbumsModel;


class ContentSchmuckartikel extends \Contao\ContentElement
{
 
    /**
     * Template
     * @var string
     */
    protected $strTemplate = 'ce_besslichschmuck';
 
    private BesslichUtil $besslichUtil;
    private CgiUtil $cgi;

    public function __construct($arrAttributes = null)
    {
        parent::__construct($arrAttributes);
        $this->besslichUtil = System::getContainer()->get(BesslichUtil::class);
        $this->cgi = System::getContainer()->get(CgiUtil::class);
    }    /**
     * Compile the content element
     */
    protected function compile()
    {
 //\System::log('PBD Besslich Artikel compile gerufen', __METHOD__, TL_GENERAL);
        if (System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest(System::getContainer()->get('request_stack')->getCurrentRequest())) {
            $this->genBeOutput();
        } else {
            $this->genFeOutput();
        }
    }
 
    /**
     * Erzeugt die Ausgabe für das Backend. zur Uebersichtsdarstellung des ce Elements
     * @return string
     */
    private function genBeOutput()
    {
    //\System::log('PBD Besslich Artikel compile gerufen singleSrc ' . $this->singleSRC , __METHOD__, TL_GENERAL);
    //\System::log('PBD Besslich Artikel compile gerufen singleSrc path ' . checkSchmuck::$schmuckpath , __METHOD__, TL_GENERAL);
        $this->strTemplate          = 'be_wildcard';
        $this->Template             = new \Contao\BackendTemplate($this->strTemplate);
        // Contao 5 escapes the wildcard as plain text; keep the list label textual.
        $this->Template->wildcard = (string)$this->schmuckartikelname;

    }
 
    /**
     * Erzeugt die Ausgabe für das Frontend.
     * mittels protected $strTemplate = 'ce_besslichschmuck'; template ce_besslichschmuck
     * es werden templatevariable erzeugt
     * schmuckImage:    gerednertes image
     * preisArikel:     array das den gesamten Datensatz des schuckartikels enthaelt
     * arrpreisliste:   array mit schluessel des elments aller vorhandenen artikel name + preisliste
     * divpreisliste:   gerenderte Preisliste
     * @return string
     */
    private function genFeOutput()
    {
        /* originaltext preis aud bestellnummer bestimmen
            Der reguläre Ausdruck sucht nach best.nr. gefolgt von einer Bestellnummer.
            `\b`  Wortgrenze vor `best`. So beginnt die Suche am Anfang eines Wortes. 
            `best\.`  Die Buchstaben `best` mit einem Punkt. `\.` steht für einen wörtlichen Punkt. 
            `\h*`  Null oder mehr horizontale Leerzeichen. Damit passen `best.nr.` und `best. nr.`. 
            `nr\.`  Die Buchstaben `nr` mit einem Punkt. 
            `(?:\h\|&nbsp;\|&#160;)*`  Null oder mehr horizontale Leerzeichen oder die HTML-Schreibweisen `&nbsp;` und `&#160;`. `(?:...)` 
                                        fasst die Alternativen zusammen, ohne einen zusätzlichen Eintrag in `$treffer` anzulegen. 
            `([a-z0-9][a-z0-9_-]*)`  Die Bestellnummer. Sie beginnt mit einem Buchstaben von `a` bis `z` oder einer Ziffer. Danach dürfen auch Unterstriche und Bindestriche folgen. 
            `/iu`  Der letzte `/` schließt das Muster ab. `i` ignoriert Groß- und Kleinschreibung, `u` verarbeitet den Text als UTF‑8. 
        */
        //$muster = '/\bbest\.\h*nr\.(?:\h|&nbsp;|&#160;)*([a-z0-9][a-z0-9_-]*)/iu';
/*
        $muster = '/\bbest\.\h*-?\h*nr\.(?:\h|&nbsp;|&#160;)+([^\s<]+?)(?=\h|&nbsp;|&#160;|\R|<br\s*\/?>|<\/?p\s*>|\z)/iu';

        $preisErgaenzen = function (array $treffer): string {
            $bestellnummer = $treffer[1];
            $preise = $this->besslichUtil->getPreis($bestellnummer);
            $paarpreis = trim((string) ($preise['PreisPaar2_3'] ?? ''));
            $einzelpreis = trim((string) ($preise['PreisStueck2_3'] ?? ''));
            if ($paarpreis !== '') { return $treffer[0] . '<br>paarpreis: ' . htmlspecialchars($paarpreis, ENT_QUOTES, 'UTF-8') . ' €<br>'; }
            if ($einzelpreis !== '') { return $treffer[0] . '<br>einzelpreis: ' . htmlspecialchars($einzelpreis, ENT_QUOTES, 'UTF-8') . ' €<br>'; }
            return $treffer[0] . '<br>Preis bitte nachfragen<br>';
        };

        foreach (['text', 'artikelzusatz'] as $feld) {
            $text = (string) $this->Template->{$feld};
            $this->Template->{$feld} = preg_replace_callback($muster, $preisErgaenzen, $text) ?? $text;
        }
*/
        $this->Template->text .= $this->besslichUtil->createPreislisteRender ('23', [$this->schmuckartikelname]) . '<br>';
        $preisArtikelNamen = array_merge( $preisArtikelNamen ?? [], \Contao\StringUtil::deserialize($this->preisliste ?? '', true) );
        $ausgefuellteNamen = array_filter(  $preisArtikelNamen ?? [],static fn ($name) => trim((string) $name) !== '');

        if (!empty($ausgefuellteNamen)) {
            // Mindestens ein Name ist ausgefüllt.
            $this->Template->artikelzusatz .= $this->besslichUtil->createPreislisteRender ('23', $ausgefuellteNamen) . '<br>';
        }        
        // Bild erzeugen
        $c=$this->cgi;                    // create cgi
        $objFile = \Contao\FilesModel::findByUuid($this->singleSRC);
        if ($objFile !== null) {
	        $path = $objFile->path;
            $im = "<figure class='image_container'>";
            $im .=  "<img src='$path'>";
            $im .= "</figure>";
            $this->Template->schmuckImage=$im;
            //echo "<br>" . $this->caption;
        } else {
            $this->Template->schmuckImage="";
        }
//        $this->Template->divpreisliste='<strong>preise</strong><br>'.$this->besslichUtil->createPreislisteRender('23', array_merge([$this->schmuckartikelname], $ausgefuellteNamen));
    }
}

?>
