<?php


   error_log("BBS_USERS");
   header("Content-Type: application/json; charset=UTF-8");
   header("Access-Control-Allow-Origin: *");
   header("Access-Control-Allow-Credentials: true");
   header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
   header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
   header("Access-Control-Max-Age: 3600");

   include './database.php';

   error_log("PRONTO");
   //echo "Pronto\n";


   function GetOperation()
   {
      return isset ($_GET["operation"]) ? $_GET["operation"] : "";
   }


   function GetParameter($paramName)
   {
      return isset ($_GET[$paramName]) ? $_GET[$paramName] : null;
   }


   function GetJsonValue ($oggetto,
                          $proprieta,
                          $default = null)
   {

      // Controlla se una proprietà con il nome contenuto in $proprieta esiste nell'oggetto
      if (property_exists($oggetto, $proprieta)) {

         // Accesso dinamico: se $proprieta è 'eta', PHP legge $oggetto->eta
         return $oggetto->$proprieta;
      }

      return $default;
   }


   function GetAll($phaseid)
   {
      global $tbl_matchheader;
      global $tbl_phase;
      global $tbl_team;
      global $tbl_champ;
      global $pdo;
      $where_clauses = [];
      $bind_params = [];
      $risMessage = "";
      $httpcode = 200;

      //echo "GetAll\n";
      //$step1 = new DateTime();
      //$risMessage = $risMessage . "(01)" . $step1->format("H:i:s.u") . "--";
      ob_start();
      $query = "
                  SELECT
                      thetbl.id,
                      thetbl.phaseid_link,
                      thetbl.myteamid_link,
                      thetbl.oppoteamid_link,
                      thetbl.title,
                      thetbl.matchnumber,
                      thetbl.matchdate,
                      thetbl.athome,
                      thetbl.arbitro1,
                      thetbl.arbitro2,
                      thetbl.mycoach1id_link,
                      thetbl.mycoach2id_link,
                      thetbl.oppocoach1id_link,
                      thetbl.oppocoach2id_link,
                      thetbl.myteamdelta,
                      thetbl.oppoteamdelta,
                      thetbl.myteamcolor,
                      thetbl.oppoteamcolor,
                      thetbl.location,
                      thetbl.giornata,
                      thetbl.myteamtimeout,
                      thetbl.oppoteamtimeout,
                      thetbl.matchstatus,
                      thetbl.matcheventsfile,
                      thetbl.matchdatafile,
                      thetbl.myteamincampo,
                      thetbl.oppoteamincampo,
                      thetbl.myteampoints,
                      thetbl.oppoteampoints,
                      thetbl.exportedfile,
                      tblcha.nome as champnome_lk,
                      tblmytm.nome as myteamnome_lk,
                      tbloptm.nome as oppoteamnome_lk,
                      tblpha.nome as phase_nome,
                      tblcha.id as champid_lk,
                      tblmytm.abbrev as myteamabbrev_lk,
                      tbloptm.abbrev as oppoteamabbrev_lk,
                      tblpha.abbrev as phaseabbrev_lk
                  FROM
                      " . $tbl_matchheader . " thetbl
                  LEFT JOIN
                      " . $tbl_phase . " tblpha ON thetbl.phaseid_link = tblpha.id
                  LEFT JOIN
                      " . $tbl_team . " tblmytm ON thetbl.myteamid_link = tblmytm.id
                  LEFT JOIN
                      " . $tbl_team . " tbloptm ON thetbl.oppoteamid_link = tbloptm.id
                  LEFT JOIN
                      " . $tbl_champ . " tblcha ON tblpha.champid_link = tblcha.id
               ";

      if ($phaseid !== null)
      {
         $where_clauses[] = "thetbl.phaseid_link = :phaseid_link";
         $bind_params[':phaseid_link'] = $phaseid;
      }


      if (!empty($where_clauses))
      {
         $query .= " WHERE " . implode(" AND ", $where_clauses);
      }

      $query .= " ORDER BY thetbl.matchdate, thetbl.id";

      $answer["ok"] = true;
      $answer["elements"] = [];
      try
      {
         $stmt = $pdo->prepare($query);

         foreach ($bind_params as $param_name => $param_value)
         {
            $stmt->bindValue($param_name, $param_value);
         }

         if ($stmt->execute())
         {
            $answer["elements"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
         }
         else
         {
            $answer["ok"] = false;
            $risMessage = $risMessage . "Error executing query on table.";
            $answer["elements"] = [];
            $httpcode = 500;
         }
      }
      catch (Exception $e)
      {
         $answer["ok"] = false;
         $risMessage = $risMessage . "Exception executing query on table: " . $e->getMessage();
         $answer["elements"] = [];
         $httpcode = 500;
      }
      finally
      {
         $answer["message"] = $risMessage;
      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function GetCount($phaseid)
   {
      global $tbl_matchheader;
      global $tbl_phase;
      global $tbl_team;
      global $tbl_champ;
      global $pdo;
      $where_clauses = [];
      $bind_params = [];
      $risMessage = "";
      $httpcode = 200;

      //echo "GetAll\n";
      //$step1 = new DateTime();
      //$risMessage = $risMessage . "(01)" . $step1->format("H:i:s.u") . "--";
      ob_start();
      $query = "
                  SELECT
                      thetbl.id,
                      thetbl.phaseid_link,
                      thetbl.myteamid_link,
                      thetbl.oppoteamid_link,
                      thetbl.title,
                      thetbl.matchnumber,
                      thetbl.matchdate,
                      thetbl.athome,
                      thetbl.arbitro1,
                      thetbl.arbitro2,
                      thetbl.mycoach1id_link,
                      thetbl.mycoach2id_link,
                      thetbl.oppocoach1id_link,
                      thetbl.oppocoach2id_link,
                      thetbl.myteamdelta,
                      thetbl.oppoteamdelta,
                      thetbl.myteamcolor,
                      thetbl.oppoteamcolor,
                      thetbl.location,
                      thetbl.giornata,
                      thetbl.myteamtimeout,
                      thetbl.oppoteamtimeout,
                      thetbl.matchstatus,
                      thetbl.matcheventsfile,
                      thetbl.matchdatafile,
                      thetbl.myteamincampo,
                      thetbl.oppoteamincampo,
                      thetbl.myteampoints,
                      thetbl.oppoteampoints,
                      thetbl.exportedfile,
                      tblcha.nome as champnome_lk,
                      tblmytm.nome as myteamnome_lk,
                      tbloptm.nome as oppoteamnome_lk,
                      tblpha.nome as phase_nome,
                      tblcha.id as champid_lk,
                      tblmytm.abbrev as myteamabbrev_lk,
                      tbloptm.abbrev as oppoteamabbrev_lk,
                      tblpha.abbrev as phaseabbrev_lk
                  FROM
                      " . $tbl_matchheader . " thetbl
                  LEFT JOIN
                      " . $tbl_phase . " tblpha ON thetbl.phaseid_link = tblpha.id
                  LEFT JOIN
                      " . $tbl_team . " tblmytm ON thetbl.myteamid_link = tblmytm.id
                  LEFT JOIN
                      " . $tbl_team . " tbloptm ON thetbl.oppoteamid_link = tbloptm.id
                  LEFT JOIN
                      " . $tbl_champ . " tblcha ON tblpha.champid_link = tblcha.id
               ";

      if ($phaseid !== null)
      {
         $where_clauses[] = "thetbl.phaseid_link = :phaseid_link";
         $bind_params[':phaseid_link'] = $phaseid;
      }


      if (!empty($where_clauses))
      {
         $query .= " WHERE " . implode(" AND ", $where_clauses);
      }

      $query .= " ORDER BY thetbl.id";


      $answer["ok"] = true;
      $answer["elements"] = [];
      $answer["count"] = 0;
      try
      {
         $stmt = $pdo->prepare($query); // Assumendo che $pdo sia il tuo oggetto PDO

         foreach ($bind_params as $param_name => $param_value)
         {
            $stmt->bindValue($param_name, $param_value);
         }
         if ($stmt->execute())
         {
            $answer["elements"] = [];
            $answer["count"] = $stmt->rowCount();
         }
         else
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $risMessage = $risMessage . "Error executing query on table.";
            $answer["elements"] = [];
         }
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["ok"] = false;
         $risMessage = $risMessage . "Exception executing query on table: " . $e->getMessage();
         $answer["elements"] = [];
      }
      finally
      {
         $answer["message"] = $risMessage;
      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function GetSingleElement($elementId)
   {
      global $tbl_matchheader;
      global $tbl_phase;
      global $tbl_team;
      global $tbl_champ;
      global $pdo;
      $httpcode = 200;

      ob_start();
      $query = "
                  SELECT
                      thetbl.id,
                      thetbl.phaseid_link,
                      thetbl.myteamid_link,
                      thetbl.oppoteamid_link,
                      thetbl.title,
                      thetbl.matchnumber,
                      thetbl.matchdate,
                      thetbl.athome,
                      thetbl.arbitro1,
                      thetbl.arbitro2,
                      thetbl.mycoach1id_link,
                      thetbl.mycoach2id_link,
                      thetbl.oppocoach1id_link,
                      thetbl.oppocoach2id_link,
                      thetbl.myteamdelta,
                      thetbl.oppoteamdelta,
                      thetbl.myteamcolor,
                      thetbl.oppoteamcolor,
                      thetbl.location,
                      thetbl.giornata,
                      thetbl.myteamtimeout,
                      thetbl.oppoteamtimeout,
                      thetbl.matchstatus,
                      thetbl.matcheventsfile,
                      thetbl.matchdatafile,
                      thetbl.myteamincampo,
                      thetbl.oppoteamincampo,
                      thetbl.myteampoints,
                      thetbl.oppoteampoints,
                      thetbl.exportedfile,
                      tblcha.nome as champnome_lk,
                      tblmytm.nome as myteamnome_lk,
                      tbloptm.nome as oppoteamnome_lk,
                      tblpha.nome as phase_nome,
                      tblcha.id as champid_lk,
                      tblmytm.abbrev as myteamabbrev_lk,
                      tbloptm.abbrev as oppoteamabbrev_lk,
                      tblpha.abbrev as phaseabbrev_lk
                  FROM
                      " . $tbl_matchheader . " thetbl
                  LEFT JOIN
                      " . $tbl_phase . " tblpha ON thetbl.phaseid_link = tblpha.id
                  LEFT JOIN
                      " . $tbl_team . " tblmytm ON thetbl.myteamid_link = tblmytm.id
                  LEFT JOIN
                      " . $tbl_team . " tbloptm ON thetbl.oppoteamid_link = tbloptm.id
                  LEFT JOIN
                      " . $tbl_champ . " tblcha ON tblpha.champid_link = tblcha.id
                  WHERE
                     thetbl.id = :id
               ";

      $stmt = $pdo->prepare($query);
      $stmt->bindParam(':id', $elementId);
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      try
      {
         if ($stmt->execute()) {
            $element = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($element)
            {
               $answer["elements"] = $element;
            }
            else
            {
               $httpcode = 500;
               $answer["ok"] = false;
               $answer["message"] = "Gruppo " . $elementId . " non trovato";
               $answer["elements"] = null;
            }
         }
         else
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = "Error executing query on table.";
            $answer["elements"] = [];
         }
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["ok"] = false;
         $answer["message"] = "Exception executing query on table: " . $e->getMessage();
         $answer["elements"] = [];
      }
      finally
      {
      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function EditElement($elementId,
                        $jsonDataStr)
   {
      $httpcode = 200;

      ob_start();
      $httpcode = 0;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

      /*
         $jsonDataStr è una stringa che contiene un JSON di questo formato
         {
            "id": 1,
            "phaseid_link": 1,
            "myteamid_link": 1,
            "oppoteamid_link": 5,
            "title": "DR1-1F-A01-398_Sarezzo-Caluschese_2025-09-26",
            "matchnumber": 398,
            "matchdate": "26/09/2025",
            "athome": true,
            "arbitro1": "Aly",
            "arbitro2": "Venezia",
            "mycoach1id_link": 0,
            "mycoach2id_link": 0,
            "oppocoach1id_link": 0,
            "oppocoach2id_link": 0,
            "myteamdelta": 0,
            "oppoteamdelta": 0,
            "myteamcolor": "#FFFFFF",
            "oppoteamcolor": "#0077FF",
            "location": "Sarezzo",
            "giornata": "A01",
            "myteamtimeout": "ooooooooo",
            "oppoteamtimeout": "ooooooooo",
            "matchstatus": "Termin",
            "matcheventsfile": "",
            "matchdatafile": "",
            "myteamincampo": "",
            "oppoteamincampo": "",
            "myteampoints": 84,
            "oppoteampoints": 50,
            "exportedfile": "",
            "champnome_lk": "Serie D",
            "myteamnome_lk": "Sarezzo",
            "oppoteamnome_lk": "Caluschese",
            "phasenome_lk": "Prima Fase-d",
            "champid_lk": "1",
            "myteamabbrev_lk": "SAR",
            "oppoteamabbrev_lk": "CAL",
            "phaseabbrev_lk": "1Fd"
         }
       */

      {
         global $tbl_matchheader;
         global $pdo;
         $jsonData = json_decode($jsonDataStr);
         if (($jsonData === null) && (strtolower(trim($jsonDataStr)) !== 'null'))
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = json_last_error_msg() . " :: ErrorCode: **" . json_last_error() . "**";
            $answer["elements"] = [];
         }
         else
         {
            $phaseid_link        = GetJsonValue($jsonData, "phaseid_link", 0);     
            $myteamid_link       = GetJsonValue($jsonData, "myteamid_link", 0);    
            $oppoteamid_link     = GetJsonValue($jsonData, "oppoteamid_link", 0);  
            $title               = GetJsonValue($jsonData, "title", "");           
            $matchnumber         = GetJsonValue($jsonData, "matchnumber", 0);      
            $matchdate           = GetJsonValue($jsonData, "matchdate", "");       
            $athome              = (int) GetJsonValue($jsonData, "athome", true);        
            $arbitro1            = GetJsonValue($jsonData, "arbitro1", "");        
            $arbitro2            = GetJsonValue($jsonData, "arbitro2", "");        
            $mycoach1id_link     = GetJsonValue($jsonData, "mycoach1id_link", 0);  
            $mycoach2id_link     = GetJsonValue($jsonData, "mycoach2id_link", 0);  
            $oppocoach1id_link   = GetJsonValue($jsonData, "oppocoach1id_link", 0);
            $oppocoach2id_link   = GetJsonValue($jsonData, "oppocoach2id_link", 0);
            $myteamdelta         = GetJsonValue($jsonData, "myteamdelta", 0);      
            $oppoteamdelta       = GetJsonValue($jsonData, "oppoteamdelta", 0);    
            $myteamcolor         = GetJsonValue($jsonData, "myteamcolor", "");     
            $oppoteamcolor       = GetJsonValue($jsonData, "oppoteamcolor", "");   
            $location            = GetJsonValue($jsonData, "location", "");        
            $giornata            = GetJsonValue($jsonData, "giornata", "");        
            $myteamtimeout       = GetJsonValue($jsonData, "myteamtimeout", "");   
            $oppoteamtimeout     = GetJsonValue($jsonData, "oppoteamtimeout", ""); 
            $matchstatus         = GetJsonValue($jsonData, "matchstatus", "");     
            $matcheventsfile     = GetJsonValue($jsonData, "matcheventsfile", ""); 
            $matchdatafile       = GetJsonValue($jsonData, "matchdatafile", "");   
            $myteamincampo       = GetJsonValue($jsonData, "myteamincampo", "");   
            $oppoteamincampo     = GetJsonValue($jsonData, "oppoteamincampo", ""); 
            $myteampoints        = GetJsonValue($jsonData, "myteampoints", 0);     
            $oppoteampoints      = GetJsonValue($jsonData, "oppoteampoints", 0);   
            $exportedfile        = GetJsonValue($jsonData, "exportedfile", "");

            $query = "UPDATE
                        " . $tbl_matchheader . "
                      SET
                        phaseid_link      = :phaseid_link,                             
                        myteamid_link     = :myteamid_link,    
                        oppoteamid_link   = :oppoteamid_link,  
                        title             = :title,            
                        matchnumber       = :matchnumber,      
                        matchdate         = :matchdate,        
                        athome            = :athome,           
                        arbitro1          = :arbitro1,         
                        arbitro2          = :arbitro2,         
                        mycoach1id_link   = :mycoach1id_link,  
                        mycoach2id_link   = :mycoach2id_link,  
                        oppocoach1id_link = :oppocoach1id_link,
                        oppocoach2id_link = :oppocoach2id_link,
                        myteamdelta       = :myteamdelta,      
                        oppoteamdelta     = :oppoteamdelta,    
                        myteamcolor       = :myteamcolor,      
                        oppoteamcolor     = :oppoteamcolor,    
                        location          = :location,         
                        giornata          = :giornata,         
                        myteamtimeout     = :myteamtimeout,    
                        oppoteamtimeout   = :oppoteamtimeout,  
                        matchstatus       = :matchstatus,      
                        matcheventsfile   = :matcheventsfile,  
                        matchdatafile     = :matchdatafile,    
                        myteamincampo     = :myteamincampo,    
                        oppoteamincampo   = :oppoteamincampo,  
                        myteampoints      = :myteampoints,     
                        oppoteampoints    = :oppoteampoints,   
                        exportedfile      = :exportedfile     
                      WHERE
                        id = :id
                        ";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':id',                $elementId);
            $stmt->bindParam(':phaseid_link',      $phaseid_link     );
            $stmt->bindParam(':myteamid_link',     $myteamid_link    );
            $stmt->bindParam(':oppoteamid_link',   $oppoteamid_link  );
            $stmt->bindParam(':title',             $title            );
            $stmt->bindParam(':matchnumber',       $matchnumber      );
            $stmt->bindParam(':matchdate',         $matchdate        );
            $stmt->bindParam(':athome',            $athome           );
            $stmt->bindParam(':arbitro1',          $arbitro1         );
            $stmt->bindParam(':arbitro2',          $arbitro2         );
            $stmt->bindParam(':mycoach1id_link',   $mycoach1id_link  );
            $stmt->bindParam(':mycoach2id_link',   $mycoach2id_link  );
            $stmt->bindParam(':oppocoach1id_link', $oppocoach1id_link);
            $stmt->bindParam(':oppocoach2id_link', $oppocoach2id_link);
            $stmt->bindParam(':myteamdelta',       $myteamdelta      );
            $stmt->bindParam(':oppoteamdelta',     $oppoteamdelta    );
            $stmt->bindParam(':myteamcolor',       $myteamcolor      );
            $stmt->bindParam(':oppoteamcolor',     $oppoteamcolor    );
            $stmt->bindParam(':location',          $location         );
            $stmt->bindParam(':giornata',          $giornata         );
            $stmt->bindParam(':myteamtimeout',     $myteamtimeout    );
            $stmt->bindParam(':oppoteamtimeout',   $oppoteamtimeout  );
            $stmt->bindParam(':matchstatus',       $matchstatus      );
            $stmt->bindParam(':matcheventsfile',   $matcheventsfile  );
            $stmt->bindParam(':matchdatafile',     $matchdatafile    );
            $stmt->bindParam(':myteamincampo',     $myteamincampo    );
            $stmt->bindParam(':oppoteamincampo',   $oppoteamincampo  );
            $stmt->bindParam(':myteampoints',      $myteampoints     );
            $stmt->bindParam(':oppoteampoints',    $oppoteampoints   );
            $stmt->bindParam(':exportedfile',      $exportedfile     );
            try
            {
               if ($stmt->execute())
               {
                  // tutto ok
               }
               else
               {
                  $httpcode = 500;
                  $answer["ok"] = false;
                  // Ottieni un array con le informazioni sull'errore
                  $error_info = $stmt->errorInfo();
                  // Il messaggio di errore è generalmente all'indice 2 dell'array
                  $db_error = $error_info[2];
                  $answer["message"] = "Error executing query on table: **" . $db_error . "**";
                  $answer["elements"] = [];
               }
            }
            catch (Exception $e)
            {
               $httpcode = 500;
               $answer["ok"] = false;
               $answer["message"] = "Exception executing query on table: " . $e->getMessage();
               $answer["elements"] = [];
            }
            finally
            {
            }
         }

      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function AddElement($jsonDataStr)
   {
      ob_start();
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

      /*
         $jsonDataStr è una stringa che contiene un JSON di questo formato
         {
            "id": 1,
            "phaseid_link": 1,
            "myteamid_link": 1,
            "oppoteamid_link": 5,
            "title": "DR1-1F-A01-398_Sarezzo-Caluschese_2025-09-26",
            "matchnumber": 398,
            "matchdate": "26/09/2025",
            "athome": true,
            "arbitro1": "Aly",
            "arbitro2": "Venezia",
            "mycoach1id_link": 0,
            "mycoach2id_link": 0,
            "oppocoach1id_link": 0,
            "oppocoach2id_link": 0,
            "myteamdelta": 0,
            "oppoteamdelta": 0,
            "myteamcolor": "#FFFFFF",
            "oppoteamcolor": "#0077FF",
            "location": "Sarezzo",
            "giornata": "A01",
            "myteamtimeout": "ooooooooo",
            "oppoteamtimeout": "ooooooooo",
            "matchstatus": "Termin",
            "matcheventsfile": "",
            "matchdatafile": "",
            "myteamincampo": "",
            "oppoteamincampo": "",
            "myteampoints": 84,
            "oppoteampoints": 50,
            "exportedfile": "",
            "champnome_lk": "Serie D",
            "myteamnome_lk": "Sarezzo",
            "oppoteamnome_lk": "Caluschese",
            "phasenome_lk": "Prima Fase-d",
            "champid_lk": "1",
            "myteamabbrev_lk": "SAR",
            "oppoteamabbrev_lk": "CAL",
            "phaseabbrev_lk": "1Fd"
         }
       */

      {
         global $tbl_matchheader;
         global $pdo;

         $jsonData = json_decode($jsonDataStr);
         if (($jsonData === null) && (strtolower(trim($jsonDataStr)) !== 'null'))
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = json_last_error_msg() . " :: ErrorCode: **" . json_last_error() . "**";
            $answer["elements"] = [];
         }
         else
         {
            $phaseid_link        = GetJsonValue($jsonData, "phaseid_link", 0);
            $myteamid_link       = GetJsonValue($jsonData, "myteamid_link", 0);
            $oppoteamid_link     = GetJsonValue($jsonData, "oppoteamid_link", 0);
            $title               = GetJsonValue($jsonData, "title", "");
            $matchnumber         = GetJsonValue($jsonData, "matchnumber", 0);
            $matchdate           = GetJsonValue($jsonData, "matchdate", "");
            $athome              = (int) GetJsonValue($jsonData, "athome", true);
            $arbitro1            = GetJsonValue($jsonData, "arbitro1", "");
            $arbitro2            = GetJsonValue($jsonData, "arbitro2", "");
            $mycoach1id_link     = GetJsonValue($jsonData, "mycoach1id_link", 0);
            $mycoach2id_link     = GetJsonValue($jsonData, "mycoach2id_link", 0);
            $oppocoach1id_link   = GetJsonValue($jsonData, "oppocoach1id_link", 0);
            $oppocoach2id_link   = GetJsonValue($jsonData, "oppocoach2id_link", 0);
            $myteamdelta         = GetJsonValue($jsonData, "myteamdelta", 0);
            $oppoteamdelta       = GetJsonValue($jsonData, "oppoteamdelta", 0);
            $myteamcolor         = GetJsonValue($jsonData, "myteamcolor", "");
            $oppoteamcolor       = GetJsonValue($jsonData, "oppoteamcolor", "");
            $location            = GetJsonValue($jsonData, "location", "");
            $giornata            = GetJsonValue($jsonData, "giornata", "");
            $myteamtimeout       = GetJsonValue($jsonData, "myteamtimeout", "");
            $oppoteamtimeout     = GetJsonValue($jsonData, "oppoteamtimeout", "");
            $matchstatus         = GetJsonValue($jsonData, "matchstatus", "");
            $matcheventsfile     = GetJsonValue($jsonData, "matcheventsfile", "");
            $matchdatafile       = GetJsonValue($jsonData, "matchdatafile", "");
            $myteamincampo       = GetJsonValue($jsonData, "myteamincampo", "");
            $oppoteamincampo     = GetJsonValue($jsonData, "oppoteamincampo", "");
            $myteampoints        = GetJsonValue($jsonData, "myteampoints", 0);
            $oppoteampoints      = GetJsonValue($jsonData, "oppoteampoints", 0);
            $exportedfile        = GetJsonValue($jsonData, "exportedfile", "");

            $query = "INSERT INTO
                        " . $tbl_matchheader . " (
                           phaseid_link,                              
                           myteamid_link,
                           oppoteamid_link,   
                           title,             
                           matchnumber,       
                           matchdate,         
                           athome,            
                           arbitro1,          
                           arbitro2,          
                           mycoach1id_link,   
                           mycoach2id_link,   
                           oppocoach1id_link, 
                           oppocoach2id_link, 
                           myteamdelta,       
                           oppoteamdelta,     
                           myteamcolor,       
                           oppoteamcolor,     
                           location,          
                           giornata,          
                           myteamtimeout,     
                           oppoteamtimeout,   
                           matchstatus,       
                           matcheventsfile,   
                           matchdatafile,     
                           myteamincampo,     
                           oppoteamincampo,   
                           myteampoints,      
                           oppoteampoints,    
                           exportedfile
                           )      
                         VALUES (
                           :phaseid_link,                              
                           :myteamid_link,
                           :oppoteamid_link,   
                           :title,             
                           :matchnumber,       
                           :matchdate,         
                           :athome,            
                           :arbitro1,          
                           :arbitro2,          
                           :mycoach1id_link,   
                           :mycoach2id_link,   
                           :oppocoach1id_link, 
                           :oppocoach2id_link, 
                           :myteamdelta,       
                           :oppoteamdelta,     
                           :myteamcolor,       
                           :oppoteamcolor,     
                           :location,          
                           :giornata,          
                           :myteamtimeout,     
                           :oppoteamtimeout,   
                           :matchstatus,       
                           :matcheventsfile,   
                           :matchdatafile,     
                           :myteamincampo,     
                           :oppoteamincampo,   
                           :myteampoints,      
                           :oppoteampoints,    
                           :exportedfile
                        )
                        ";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':phaseid_link',      $phaseid_link     );
            $stmt->bindParam(':myteamid_link',     $myteamid_link    );
            $stmt->bindParam(':oppoteamid_link',   $oppoteamid_link  );
            $stmt->bindParam(':title',             $title            );
            $stmt->bindParam(':matchnumber',       $matchnumber      );
            $stmt->bindParam(':matchdate',         $matchdate        );
            $stmt->bindParam(':athome',            $athome           );
            $stmt->bindParam(':arbitro1',          $arbitro1         );
            $stmt->bindParam(':arbitro2',          $arbitro2         );
            $stmt->bindParam(':mycoach1id_link',   $mycoach1id_link  );
            $stmt->bindParam(':mycoach2id_link',   $mycoach2id_link  );
            $stmt->bindParam(':oppocoach1id_link', $oppocoach1id_link);
            $stmt->bindParam(':oppocoach2id_link', $oppocoach2id_link);
            $stmt->bindParam(':myteamdelta',       $myteamdelta      );
            $stmt->bindParam(':oppoteamdelta',     $oppoteamdelta    );
            $stmt->bindParam(':myteamcolor',       $myteamcolor      );
            $stmt->bindParam(':oppoteamcolor',     $oppoteamcolor    );
            $stmt->bindParam(':location',          $location         );
            $stmt->bindParam(':giornata',          $giornata         );
            $stmt->bindParam(':myteamtimeout',     $myteamtimeout    );
            $stmt->bindParam(':oppoteamtimeout',   $oppoteamtimeout  );
            $stmt->bindParam(':matchstatus',       $matchstatus      );
            $stmt->bindParam(':matcheventsfile',   $matcheventsfile  );
            $stmt->bindParam(':matchdatafile',     $matchdatafile    );
            $stmt->bindParam(':myteamincampo',     $myteamincampo    );
            $stmt->bindParam(':oppoteamincampo',   $oppoteamincampo  );
            $stmt->bindParam(':myteampoints',      $myteampoints     );
            $stmt->bindParam(':oppoteampoints',    $oppoteampoints   );
            $stmt->bindParam(':exportedfile',      $exportedfile     );
            try
            {
               if ($stmt->execute())
               {
                  // tutto ok
               }
               else
               {
                  $httpcode = 500;
                  $answer["ok"] = false;
                  // Ottieni un array con le informazioni sull'errore
                  $error_info = $stmt->errorInfo();
                  // Il messaggio di errore è generalmente all'indice 2 dell'array
                  $db_error = $error_info[2];
                  $answer["message"] = "Error executing query on table: **" . $db_error . "**";
                  $answer["elements"] = [];
               }
            }
            catch (Exception $e)
            {
               $httpcode = 500;
               $answer["ok"] = false;
               $answer["message"] = "Exception executing query on table: " . $e->getMessage();
               $answer["elements"] = [];
            }
            finally
            {
            }
         }
      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function DeleteElement($elementId)
   {
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      global $tbl_matchheader;
      global $pdo;

      ob_start();
      $query = "
                 DELETE FROM 
                    " . $tbl_matchheader . " 
                 WHERE 
                    id = :id
                    ";
      $stmt = $pdo->prepare($query);
      $stmt->bindParam(':id', $elementId);

      try
      {
         if ($stmt->execute()) {
            // tutto ok
            $totRighe = $stmt->rowCount();
            if ($totRighe > 0)
            {
            }
            else
            {
               $httpcode = 404;
               $answer["ok"] = false;
               $answer["message"] = "Nessun dato cancellato: id non presente nel database";
               $answer["elements"] = [];
            }
         }
         else
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = "Error executing query on table: '" . $stmt->queryString . "' : " . $stmt->errorInfo()[2];
            $answer["elements"] = [];

         }
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["ok"] = false;
         $answer["message"] = "Exception executing query on table: " . $e->getMessage();
         $answer["elements"] = [];
      }
      finally
      {
      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   ////////////////////////////////
   /// main code
   ////////////////////////////////

   $method = $_SERVER['REQUEST_METHOD'];
   //echo "Method: '" . $method . "'\n";
   $operation = GetOperation();
   if (!$operation)
      $operation = "all";
   //echo "Operation: '" . $operation . "'\n";

   switch ($method) {
      case "GET":
         switch ($operation) {
            case "all": // returns all elements
               $phaseId = GetParameter("phase");
               GetAll($phaseId);
               break;
            case "count": // returns all elements
               $phaseId = GetParameter("phase");
               GetCount ($phaseId);
               break;
            case "single": // returns a single element if the id is provided
               $elemId = GetParameter("id");
               if ($elemId)
                  GetSingleElement($elemId);
               break;
            case "edit": // modify the element in database
               $elemId = GetParameter("id");
               $data = GetParameter("data");
               if ($elemId)
                  EditElement($elemId, $data);
               break;
            case "add": // add a new element in database
               $data = GetParameter("data");
               AddElement($data);
               break;
            case "delete": // remove an element from database
               $elemId = GetParameter("id");
               if ($elemId)
                  DeleteElement($elemId);
               break;
            default:
               $phaseId = GetParameter("phase");
               GetAll($phaseId);
               break;
         }
         break;
      case "POST":
         $answer["ok"] = false;
         $answer["message"] = "POST not supported: use GET instead";
         $answer["elements"] = [];
         http_response_code(501);
         echo json_encode($answer);
         break;
      case "PUT":
         $answer["ok"] = false;
         $answer["message"] = "PUT not supported: use GET instead";
         $answer["elements"] = [];
         http_response_code(501);
         echo json_encode($answer);
         break;
      case "DELETE":
         $answer["ok"] = false;
         $answer["message"] = "DELETE not supported: use GET instead";
         $answer["elements"] = [];
         http_response_code(501);
         echo json_encode($answer);
         break;
      default:
         $answer["ok"] = false;
         $answer["message"] = "Command not supported: '" . $method . "'";
         $answer["elements"] = [];
         http_response_code(501);
         echo json_encode($answer);
         break;
   }
?>
