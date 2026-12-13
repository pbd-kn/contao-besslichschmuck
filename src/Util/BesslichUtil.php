<?php

declare(strict_types=1);


namespace Pbdkn\ContaoBesslichschmuck\Util;

use Doctrine\DBAL\Connection;
use Pbdkn\ContaoBesslichschmuck\Util\CgiUtil;
use Contao\FilesModel;
use Pbdkn\ContaoBesslichschmuck\Model\SchmuckartikelModel;



class BesslichUtil
{
    private Connection $connection;
    private CgiUtil $cgiUtil;
    private PriceDirectory $priceDirectory;
    public function __construct( Connection $connection, CgiUtil $cgiUtil,)
    {
            $this->connection = $connection;
            $this->cgiUtil=$cgiUtil;
            $this->priceDirectory = new PriceDirectory($connection);
    }
    /**
     * @throws \Exception
     */
  /* Liefert veröffentlichte Einträge aus der Tabellenverwaltung.
   */
  public function findPrices(array $filters = []): array
  {
    return $this->priceDirectory->filter($filters);
  }
  /* Liefert den zugeordneten Preiseintrag zu einer Artikelbezeichnung.
   */
  public function getPreis( string $artikel): array
  {
    return $this->priceDirectory->get($artikel);
  }

  public function ergaenzePreiseImArtikelzusatz(string $text): string
  {
    $muster = '/(\bbest\.\h*-?\h*nr\.(?:\h|&nbsp;|&#160;)+([^\s<]+?)(?=\s|&nbsp;|&#160;|<|\z).*?)(<br\s*\/?>|<\/p\s*>|\R|\z)/isu';

    return preg_replace_callback($muster, function (array $treffer): string {
      $bestellnummer = $treffer[2];
      $preise = $this->getPreis($bestellnummer);
      $paarpreis = trim($preise['PreisPaar2_3'] ?? '');
      $stueckpreis = trim($preise['PreisStueck2_3'] ?? '');
      if ($paarpreis === '' && $stueckpreis === '') {
        return $treffer[0];
      }

      $preistext = $paarpreis !== '' ? "paar $paarpreis" : "einzel $stueckpreis";
      $preiszeile = htmlspecialchars("preis $bestellnummer: $preistext €", ENT_QUOTES, 'UTF-8');

      $zeilenende = $treffer[3];
      if ($zeilenende !== '' && $zeilenende[0] !== '<') {
        $zeilenende = '<br>' . $zeilenende;
      }

      return $treffer[1] . '<br>' . $preiszeile . $zeilenende;
    }, $text) ?? $text;
  }
  /*
   * erzeugt eine gerenderte Preisliste 
   *              für den $schmuckartikel
   *              und macht evtl. die deserialize für die zusatzartikel
   * Art = EK Einkauf
   *     = 23 VK 2.3
   *     = 25 VK 2.5
   *  Default bei falscher eingabe 23
   */
   public function createFullPreislisteRender (string $art, $schmuckartikel,  $serialarrNamen): string
  {
      $preisArtikelNamen=[];
      $preisArtikelNamen[]=$schmuckartikel;  // preis des schmuckartikel selbst
      
      if (isset($serialarrNamen) &&  ($serialarrNamen!= '')) {  // prüfen ob zusaetzliche Preise  da  
            $arr =  \Contao\StringUtil::deserialize($serialarrNamen, true);  // preisliste ist die eingabe von mehreren Namen fuer die die Preise angezeigtwerden soll
            foreach ($arr as $k=>$v) {
              $preisArtikelNamen[]=$v;  // zusatzartikel übenehmen
            }   
      }
      return $this->createPreislisteRender($art,$preisArtikelNamen);  
  }
  
  /* 
   * erzeugt eine gerenderte Preisliste aller in array $arrNamen enthaltenen Felder
   * Art = EK Einkauf
   *     = 23 VK 2.3
   *     = 25 VK 2.5
   *  Default bei falscher eingabe 23
   */
  public function createPreislisteRender (string $art, array $arrNamen): string
  {
      $c=$this->cgiUtil;
      $indStueck='PreisStueck2_3';
      $indPaar='PreisPaar2_3';
      $art = strtolower($art);
      if ($art == '25') {
        $indStueck='PreisStueck2_5';
        $indPaar='PreisPaar2_5';
      } else if ($art == 'ek') {
        $indStueck='PreisStueckEK';
        $indPaar='PreisPaarEK';
      }
      $html=$c->div(array("class"=>"preistabelle"));
      $html.=$c->table(array("class"=>"tablepreistabelle"));
      $html.=$c->tbody();      
      foreach ($arrNamen as $name) {
        $arrPr=$this->getPreis($name);
        $preisPaar = trim($arrPr[$indPaar] ?? '');
        $preisStueck = trim($arrPr[$indStueck] ?? '');
        if ($preisPaar === '' && $preisStueck === '') {
          continue;
        }

        $html.=$c->tr();
//        $html.=$c->td(array('class'=>'tl_preisliste tl_preislisteName '),"$name:");
        if ($preisPaar !== '') {
          $html.=$c->td(array('class'=>'tl_preisliste tl_preislistePaarPr'),"preis $name: paar $preisPaar €");
        } else {
          $html.=$c->td(array('class'=>'tl_preisliste tl_preislisteStueckPr'),"preis $name: einzel $preisStueck €");
        }
        $html.=$c->end_tr();
      }
      $html.=$c->end_tbody();
      $html.=$c->end_table();
      $html.=$c->end_div(); 
      return $html;
  }
  /* 
   * erzeugt ein Array eines Schmuckartikels aus dem artikel mit dem aliasnamen
   * Alias alias name
   * Return
   *  $arr['data']=$dataArr;
   *     $dataArr['schmuckartikelname']=schmuckartikelname;
   *     $dataArr['text']=text;
   *     $dataArr['singleSRC']=utf8_encode($schmuckartikel->singleSRC); wohl irrelevant
   *     $dataArr['imgPath']
   *     $dataArr['artikelzusatz']
   *     $dataArr['preisliste']=utf8_encode($schmuckartikel->preisliste); namen der in der Preisliste vorhanden
   *     $dataArr['customTpl']=utf8_encode($schmuckartikel->customTpl); für popup
   *     $dataArr['zusatzinfo']=utf8_encode($schmuckartikel->zusatzinfo); für popup
   *  $arr['error']=$errArr;
   *  $arr['debug']=$debArr;
   */
  public function getSchmuckartikelFromAlias (string $alias): array
  {
      $resArr['data']=[];
      $resArr['error']=[];
      $resArr['debug']=[];
      $dataArr=[];
      $errArr=[];
      $debArr=[];
      $schmuckartikel = SchmuckartikelModel::findOneBy('schmuckartikelname', $alias);

      if ($schmuckartikel === null) {
          // Wenn kein Artikel gefunden wurde, gib Error zurück
        $errArr[]='Artikel Alias: "'.$alias.'" nicht gefunden';
      } else {
        $dataArr['schmuckartikelname']=$schmuckartikel->schmuckartikelname;
        //$text = preg_replace('/^\x{EF}\x{BB}\x{BF}/u', '', $schmuckartikel->text);
        $dataArr['text']=$schmuckartikel->text;
        $dataArr['singleSRC']=utf8_encode((string)$schmuckartikel->singleSRC);
        // Suche das FileModel anhand der UUID
        $fileModel = FilesModel::findByUuid($schmuckartikel->singleSRC);
        if ($fileModel === null) {
            // Wenn die UUID nicht gefunden wurde, gib eine Fehlermeldung aus 
          $errArr[]='uuid von singleSRC nicht im FileModel';
          $dataArr['imgPath']="";
        } else {
          $dataArr['imgPath']=$fileModel->path;
        }
        //$dataArr['artikelzusatz']=utf8_encode($schmuckartikel->artikelzusatz);
        //if (isset($schmuckartikel->artikelzusatz))$dataArr['artikelzusatz']=preg_replace('/^\x{EF}\x{BB}\x{BF}/u', '', $schmuckartikel->artikelzusatz);
        if (isset($schmuckartikel->artikelzusatz))$dataArr['artikelzusatz']=$schmuckartikel->artikelzusatz;
        else $dataArr['artikelzusatz']='';
        $dataArr['preisliste']=$schmuckartikel->preisliste;
        $dataArr['customTpl']=$schmuckartikel->customTpl;
        $dataArr['zusatzinfo']=$schmuckartikel->zusatzinfo;
      }
      $arr['data']=$dataArr;
      $arr['error']=$errArr;
      $arr['debug']=$debArr;
      return $arr;
  }

}
 
 