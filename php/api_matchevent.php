<?php


   error_log("BBS_MATCHEVENT");
   header("Content-Type: application/json; charset=UTF-8");
   header("Access-Control-Allow-Origin: *");
   header("Access-Control-Allow-Credentials: true");
   header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
   header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
   header("Access-Control-Max-Age: 3600");

   include './database.php';

   error_log("PRONTO");


   $SEQ_STEP = 1000;

   // Valori ammessi da bbs_matchevent.eventtype (ENUM): un valore diverso verrebbe salvato da MySQL come
   // stringa vuota senza errori, perdendo il tipo dell'evento. Va tenuto allineato con l'ENUM.
   $EVENT_TYPES = ['CLOCK_START', 'CLOCK_STOP', 'PERIOD_START', 'PERIOD_END', 'TIMEOUT', 'STARTING_FIVE',
                   'SUBSTITUTION', 'FOUL', 'FOUL_SUFFERED', 'SHOT', 'ASSIST', 'REBOUND', 'TURNOVER', 'STEAL',
                   'BLOCK', 'CHECKPOINT'];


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
      if (property_exists($oggetto, $proprieta)) {
         return $oggetto->$proprieta;
      }

      return $default;
   }


   function GetAll($matchHeaderId, $quarterId)
   {
      global $tbl_matchevent;
      global $tbl_quarter;
      global $tbl_player;
      global $pdo;
      $where_clauses = [];
      $bind_params = [];
      $risMessage = "";
      $httpcode = 200;

      ob_start();
      $query = "
                  SELECT
                      thetbl.id,
                      thetbl.matchheaderid_link,
                      thetbl.quarterid_link,
                      thetbl.seq,
                      thetbl.timeremaining,
                      thetbl.eventtype,
                      thetbl.ismyteam,
                      thetbl.playerid_link,
                      thetbl.player2id_link,
                      thetbl.subtype,
                      thetbl.shottype,
                      thetbl.made,
                      thetbl.points,
                      thetbl.ftawarded,
                      thetbl.courtx,
                      thetbl.courty,
                      thetbl.extra,
                      thetbl.clientuid,
                      tblq.num as quarternum_lk,
                      tblpla.nomedisp as playername_lk,
                      tblpla2.nomedisp as player2name_lk
                  FROM
                      " . $tbl_matchevent . " thetbl
                  LEFT JOIN
                      " . $tbl_quarter . " tblq ON thetbl.quarterid_link = tblq.id
                  LEFT JOIN
                      " . $tbl_player . " tblpla ON thetbl.playerid_link = tblpla.id
                  LEFT JOIN
                      " . $tbl_player . " tblpla2 ON thetbl.player2id_link = tblpla2.id
               ";

      if ($matchHeaderId !== null)
      {
         $where_clauses[] = "thetbl.matchheaderid_link = :matchid_link";
         $bind_params[':matchid_link'] = $matchHeaderId;
      }

      if ($quarterId !== null)
      {
         $where_clauses[] = "thetbl.quarterid_link = :quarterid_link";
         $bind_params[':quarterid_link'] = $quarterId;
      }

      if (!empty($where_clauses))
      {
         $query .= " WHERE " . implode(" AND ", $where_clauses);
      }

      $query .= " ORDER BY tblq.num, thetbl.seq, thetbl.id";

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


   function GetCount($matchHeaderId)
   {
      global $tbl_matchevent;
      global $pdo;
      $where_clauses = [];
      $bind_params = [];
      $risMessage = "";
      $httpcode = 200;

      ob_start();
      $query = "
                  SELECT
                      thetbl.id
                  FROM
                      " . $tbl_matchevent . " thetbl
               ";

      if ($matchHeaderId !== null)
      {
         $where_clauses[] = "thetbl.matchheaderid_link = :matchid_link";
         $bind_params[':matchid_link'] = $matchHeaderId;
      }

      if (!empty($where_clauses))
      {
         $query .= " WHERE " . implode(" AND ", $where_clauses);
      }

      $answer["ok"] = true;
      $answer["elements"] = [];
      $answer["count"] = 0;
      try
      {
         $stmt = $pdo->prepare($query);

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
      global $tbl_matchevent;
      global $tbl_quarter;
      global $tbl_player;
      global $pdo;
      $httpcode = 200;

      ob_start();
      $query = "
                  SELECT
                      thetbl.id,
                      thetbl.matchheaderid_link,
                      thetbl.quarterid_link,
                      thetbl.seq,
                      thetbl.timeremaining,
                      thetbl.eventtype,
                      thetbl.ismyteam,
                      thetbl.playerid_link,
                      thetbl.player2id_link,
                      thetbl.subtype,
                      thetbl.shottype,
                      thetbl.made,
                      thetbl.points,
                      thetbl.ftawarded,
                      thetbl.courtx,
                      thetbl.courty,
                      thetbl.extra,
                      thetbl.clientuid,
                      tblq.num as quarternum_lk,
                      tblpla.nomedisp as playername_lk,
                      tblpla2.nomedisp as player2name_lk
                  FROM
                      " . $tbl_matchevent . " thetbl
                  LEFT JOIN
                      " . $tbl_quarter . " tblq ON thetbl.quarterid_link = tblq.id
                  LEFT JOIN
                      " . $tbl_player . " tblpla ON thetbl.playerid_link = tblpla.id
                  LEFT JOIN
                      " . $tbl_player . " tblpla2 ON thetbl.player2id_link = tblpla2.id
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
               $answer["message"] = "Evento " . $elementId . " non trovato";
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


   function ReadEventFields($jsonData)
   {
      $fields = [];
      $fields['matchheaderid_link'] = GetJsonValue($jsonData, "matchheaderid_link", 0);
      $fields['quarterid_link']     = GetJsonValue($jsonData, "quarterid_link", 0);
      $fields['timeremaining']      = GetJsonValue($jsonData, "timeremaining", 0);
      $fields['eventtype']          = GetJsonValue($jsonData, "eventtype", "");
      $fields['ismyteam']           = GetJsonValue($jsonData, "ismyteam", null);
      $fields['playerid_link']      = GetJsonValue($jsonData, "playerid_link", null);
      $fields['player2id_link']     = GetJsonValue($jsonData, "player2id_link", null);
      $fields['subtype']            = GetJsonValue($jsonData, "subtype", null);
      $fields['shottype']           = GetJsonValue($jsonData, "shottype", null);
      $fields['made']               = GetJsonValue($jsonData, "made", null);
      $fields['points']             = GetJsonValue($jsonData, "points", null);
      $fields['ftawarded']          = GetJsonValue($jsonData, "ftawarded", null);
      $fields['courtx']             = GetJsonValue($jsonData, "courtx", null);
      $fields['courty']             = GetJsonValue($jsonData, "courty", null);
      $fields['extra']              = GetJsonValue($jsonData, "extra", null);
      // identificativo generato dal client: rende idempotente il reinvio dello stesso evento
      $fields['clientuid']          = GetJsonValue($jsonData, "clientuid", null);
      // alternativa a quarterid_link: numero del quarto (1..8), il record bbs_quarter viene creato se manca
      $fields['quarternum']         = GetJsonValue($jsonData, "quarternum", null);
      return $fields;
   }


   function InsertEventRow($fields, $seq)
   {
      global $tbl_matchevent;
      global $pdo;

      $query = "INSERT INTO
                  " . $tbl_matchevent . " (
                     matchheaderid_link,
                     quarterid_link,
                     seq,
                     timeremaining,
                     eventtype,
                     ismyteam,
                     playerid_link,
                     player2id_link,
                     subtype,
                     shottype,
                     made,
                     points,
                     ftawarded,
                     courtx,
                     courty,
                     extra,
                     clientuid
                     )
                   VALUES (
                     :matchheaderid_link,
                     :quarterid_link,
                     :seq,
                     :timeremaining,
                     :eventtype,
                     :ismyteam,
                     :playerid_link,
                     :player2id_link,
                     :subtype,
                     :shottype,
                     :made,
                     :points,
                     :ftawarded,
                     :courtx,
                     :courty,
                     :extra,
                     :clientuid
                  )
                  ";
      $stmt = $pdo->prepare($query);
      $stmt->bindParam(':matchheaderid_link', $fields['matchheaderid_link']);
      $stmt->bindParam(':quarterid_link',     $fields['quarterid_link']);
      $stmt->bindParam(':seq',                $seq);
      $stmt->bindParam(':timeremaining',      $fields['timeremaining']);
      $stmt->bindParam(':eventtype',          $fields['eventtype']);
      $stmt->bindParam(':ismyteam',           $fields['ismyteam']);
      $stmt->bindParam(':playerid_link',      $fields['playerid_link']);
      $stmt->bindParam(':player2id_link',     $fields['player2id_link']);
      $stmt->bindParam(':subtype',            $fields['subtype']);
      $stmt->bindParam(':shottype',           $fields['shottype']);
      $stmt->bindParam(':made',               $fields['made']);
      $stmt->bindParam(':points',             $fields['points']);
      $stmt->bindParam(':ftawarded',          $fields['ftawarded']);
      $stmt->bindParam(':courtx',             $fields['courtx']);
      $stmt->bindParam(':courty',             $fields['courty']);
      $stmt->bindParam(':extra',              $fields['extra']);
      $stmt->bindParam(':clientuid',          $fields['clientuid']);

      $result = [];
      $result['ok'] = $stmt->execute();
      $result['error'] = $result['ok'] ? null : $stmt->errorInfo()[2];
      return $result;
   }


   function AddElement($jsonDataStr)
   {
      global $tbl_matchevent;
      global $pdo;
      global $SEQ_STEP;

      ob_start();
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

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
         $fields = ReadEventFields($jsonData);
         try
         {
            $addResult = AddEventFields($fields);
            if (!$addResult['ok'])
            {
               $httpcode = 500;
               $answer["ok"] = false;
               $answer["message"] = "Error executing query on table: **" . $addResult['error'] . "**";
               $answer["elements"] = [];
            }
            else
            {
               $answer["elements"]["id"] = $addResult['id'];
               $answer["elements"]["seq"] = $addResult['seq'];
            }
         }
         catch (Exception $e)
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = "Exception executing query on table: " . $e->getMessage();
            $answer["elements"] = [];
         }
      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function InsertBackfillEvent($jsonDataStr)
   {
      global $tbl_matchevent;
      global $pdo;
      global $SEQ_STEP;

      ob_start();
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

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
         $fields = ReadEventFields($jsonData);
         $targetTime = intval($fields['timeremaining']);

         try
         {
            $listQuery = "SELECT id, seq, timeremaining FROM " . $tbl_matchevent . " WHERE quarterid_link = :quarterid_link ORDER BY seq ASC, id ASC";
            $listStmt = $pdo->prepare($listQuery);
            $listStmt->bindParam(':quarterid_link', $fields['quarterid_link']);
            $listStmt->execute();
            $rows = $listStmt->fetchAll(PDO::FETCH_ASSOC);

            $prevSeq = null;
            $nextSeq = null;
            foreach ($rows as $row)
            {
               if (intval($row['timeremaining']) >= $targetTime)
               {
                  $prevSeq = intval($row['seq']);
               }
               else
               {
                  $nextSeq = intval($row['seq']);
                  break;
               }
            }

            if ($prevSeq === null && $nextSeq === null)
            {
               $newSeq = $SEQ_STEP;
            }
            else if ($prevSeq === null)
            {
               $newSeq = intdiv($nextSeq, 2);
               if ($newSeq < 1) { $newSeq = 1; }
            }
            else if ($nextSeq === null)
            {
               $newSeq = $prevSeq + $SEQ_STEP;
            }
            else
            {
               if (($nextSeq - $prevSeq) <= 1)
               {
                  // gap esaurito: rinumera tutti gli eventi del quarto con step pieno
                  $renum = $SEQ_STEP;
                  foreach ($rows as $row)
                  {
                     $updQuery = "UPDATE " . $tbl_matchevent . " SET seq = :newseq WHERE id = :id";
                     $updStmt = $pdo->prepare($updQuery);
                     $updStmt->bindParam(':newseq', $renum);
                     $updStmt->bindParam(':id', $row['id']);
                     $updStmt->execute();

                     if (intval($row['seq']) == $prevSeq) { $prevSeq = $renum; }
                     if (intval($row['seq']) == $nextSeq) { $nextSeq = $renum; }

                     $renum += $SEQ_STEP;
                  }
               }
               $newSeq = intdiv($prevSeq + $nextSeq, 2);
            }

            $insertResult = InsertEventRow($fields, $newSeq);
            if (!$insertResult['ok'])
            {
               $httpcode = 500;
               $answer["ok"] = false;
               $answer["message"] = "Error executing query on table: **" . $insertResult['error'] . "**";
               $answer["elements"] = [];
            }
            else
            {
               $answer["elements"]["id"] = $pdo->lastInsertId();
               $answer["elements"]["seq"] = $newSeq;
            }
         }
         catch (Exception $e)
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = "Exception executing query on table: " . $e->getMessage();
            $answer["elements"] = [];
         }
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
      global $tbl_matchevent;
      global $pdo;
      $httpcode = 200;

      ob_start();
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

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
         // nota: matchheaderid_link, quarterid_link e seq non sono modificabili da qui:
         // spostare un evento tra quarti/partite o riposizionarlo nell'ordine non è
         // un'operazione di edit, richiede cancellazione + reinserimento (add/insert)
         $eventtype      = GetJsonValue($jsonData, "eventtype", "");
         $timeremaining  = GetJsonValue($jsonData, "timeremaining", 0);
         $ismyteam       = GetJsonValue($jsonData, "ismyteam", null);
         $playerid_link  = GetJsonValue($jsonData, "playerid_link", null);
         $player2id_link = GetJsonValue($jsonData, "player2id_link", null);
         $subtype        = GetJsonValue($jsonData, "subtype", null);
         $shottype       = GetJsonValue($jsonData, "shottype", null);
         $made           = GetJsonValue($jsonData, "made", null);
         $points         = GetJsonValue($jsonData, "points", null);
         $ftawarded      = GetJsonValue($jsonData, "ftawarded", null);
         $courtx         = GetJsonValue($jsonData, "courtx", null);
         $courty         = GetJsonValue($jsonData, "courty", null);
         $extra          = GetJsonValue($jsonData, "extra", null);

         $query = "UPDATE
                     " . $tbl_matchevent . "
                   SET
                     eventtype      = :eventtype,
                     timeremaining  = :timeremaining,
                     ismyteam       = :ismyteam,
                     playerid_link  = :playerid_link,
                     player2id_link = :player2id_link,
                     subtype        = :subtype,
                     shottype       = :shottype,
                     made           = :made,
                     points         = :points,
                     ftawarded      = :ftawarded,
                     courtx         = :courtx,
                     courty         = :courty,
                     extra          = :extra
                   WHERE
                     id = :id
                     ";
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':id',              $elementId);
         $stmt->bindParam(':eventtype',       $eventtype);
         $stmt->bindParam(':timeremaining',   $timeremaining);
         $stmt->bindParam(':ismyteam',        $ismyteam);
         $stmt->bindParam(':playerid_link',   $playerid_link);
         $stmt->bindParam(':player2id_link',  $player2id_link);
         $stmt->bindParam(':subtype',         $subtype);
         $stmt->bindParam(':shottype',        $shottype);
         $stmt->bindParam(':made',            $made);
         $stmt->bindParam(':points',          $points);
         $stmt->bindParam(':ftawarded',       $ftawarded);
         $stmt->bindParam(':courtx',          $courtx);
         $stmt->bindParam(':courty',          $courty);
         $stmt->bindParam(':extra',           $extra);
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
               $error_info = $stmt->errorInfo();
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
      global $tbl_matchevent;
      global $pdo;

      ob_start();
      $query = "
                 DELETE FROM
                    " . $tbl_matchevent . "
                 WHERE
                    id = :id
                    ";
      $stmt = $pdo->prepare($query);
      $stmt->bindParam(':id', $elementId);

      try
      {
         if ($stmt->execute()) {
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


   function DeleteFullMatch($matchHeaderId)
   {
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      global $tbl_matchevent;
      global $pdo;

      ob_start();
      $query = "
                 DELETE FROM
                    " . $tbl_matchevent . "
                 WHERE matchheaderid_link = :mhid";
      $stmt = $pdo->prepare($query);
      $stmt->bindParam(':mhid', $matchHeaderId);
      try
      {
         if ($stmt->execute()) {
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


   // Id del record bbs_quarter (matchheaderid, num), creato con i valori iniziali se non esiste ancora:
   // permette al client di inviare eventi indicando solo il numero del quarto (anche offline, senza
   // conoscere gli id del server).
   function EnsureQuarterId($matchHeaderId, $num)
   {
      global $tbl_quarter;
      global $pdo;

      $selStmt = $pdo->prepare("SELECT id FROM " . $tbl_quarter . " WHERE matchheaderid_link = :mhid AND num = :num ORDER BY id LIMIT 1");
      $selStmt->bindValue(':mhid', $matchHeaderId);
      $selStmt->bindValue(':num', $num);
      $selStmt->execute();
      $row = $selStmt->fetch(PDO::FETCH_ASSOC);
      if ($row)
         return intval($row['id']);

      $insStmt = $pdo->prepare("INSERT INTO " . $tbl_quarter . " (matchheaderid_link, num, isregular, status,
                                   myteamstartpoint, oppoteamstartpoint, myteamcurrpoint, oppoteamcurrpoint,
                                   myteamfouls, oppoteamfouls, myteambonus, oppoteambonus, timeremaining)
                                VALUES (:mhid, :num, :isregular, 'NOTPLAYED', 0, 0, 0, 0, 0, 0, 0, 0, 0)");
      $insStmt->bindValue(':mhid', $matchHeaderId);
      $insStmt->bindValue(':num', $num);
      $insStmt->bindValue(':isregular', ($num <= 4) ? 1 : 0);
      $insStmt->execute();
      return intval($pdo->lastInsertId());
   }


   // Evento già presente con questo clientuid (reinvio dopo una risposta persa): null se non c'è
   function FindEventByClientUid($clientUid)
   {
      global $tbl_matchevent;
      global $pdo;

      if (($clientUid === null) || ($clientUid === ""))
         return null;
      $stmt = $pdo->prepare("SELECT id, seq FROM " . $tbl_matchevent . " WHERE clientuid = :uid LIMIT 1");
      $stmt->bindValue(':uid', $clientUid);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      return $row ? $row : null;
   }


   // Accoda un evento (seq = max+step sul suo quarto). Idempotente sul clientuid.
   // Ritorna ['ok' => bool, 'id' => ..., 'seq' => ..., 'error' => ...]
   function AddEventFields($fields)
   {
      global $tbl_matchevent;
      global $pdo;
      global $SEQ_STEP;
      global $EVENT_TYPES;

      if (!in_array($fields['eventtype'], $EVENT_TYPES, true))
         return ['ok' => false, 'id' => null, 'seq' => null, 'error' => "eventtype non valido: '" . $fields['eventtype'] . "'"];

      $existing = FindEventByClientUid($fields['clientuid']);
      if ($existing !== null)
         return ['ok' => true, 'id' => intval($existing['id']), 'seq' => intval($existing['seq']), 'error' => null];

      if ((intval($fields['quarterid_link']) <= 0) && (intval($fields['quarternum']) > 0))
         $fields['quarterid_link'] = EnsureQuarterId($fields['matchheaderid_link'], intval($fields['quarternum']));

      $maxQuery = "SELECT COALESCE(MAX(seq), 0) as maxseq FROM " . $tbl_matchevent . " WHERE quarterid_link = :quarterid_link";
      $maxStmt = $pdo->prepare($maxQuery);
      $maxStmt->bindParam(':quarterid_link', $fields['quarterid_link']);
      $maxStmt->execute();
      $maxRow = $maxStmt->fetch(PDO::FETCH_ASSOC);
      $newSeq = intval($maxRow['maxseq']) + $SEQ_STEP;

      $insertResult = InsertEventRow($fields, $newSeq);
      if (!$insertResult['ok'])
         return ['ok' => false, 'id' => null, 'seq' => null, 'error' => $insertResult['error']];
      return ['ok' => true, 'id' => intval($pdo->lastInsertId()), 'seq' => $newSeq, 'error' => null];
   }


   // Crea o aggiorna lo stato di un quarto, identificato da (matchheaderid_link, num)
   function UpsertQuarter($jsonData)
   {
      global $tbl_quarter;
      global $pdo;

      $matchHeaderId = GetJsonValue($jsonData, "matchheaderid_link", 0);
      $num           = intval(GetJsonValue($jsonData, "num", 0));
      if (($matchHeaderId <= 0) || ($num <= 0))
         return ['ok' => false, 'error' => "matchheaderid_link/num mancanti"];
      $quarterId = EnsureQuarterId($matchHeaderId, $num);

      $stmt = $pdo->prepare("UPDATE " . $tbl_quarter . " SET
                                isregular          = :isregular,
                                status             = :status,
                                myteamstartpoint   = :myteamstartpoint,
                                oppoteamstartpoint = :oppoteamstartpoint,
                                myteamcurrpoint    = :myteamcurrpoint,
                                oppoteamcurrpoint  = :oppoteamcurrpoint,
                                myteamfouls        = :myteamfouls,
                                oppoteamfouls      = :oppoteamfouls,
                                myteambonus        = :myteambonus,
                                oppoteambonus      = :oppoteambonus,
                                timeremaining      = :timeremaining
                             WHERE id = :id");
      $stmt->bindValue(':isregular',          GetJsonValue($jsonData, "isregular", ($num <= 4)) ? 1 : 0);
      $stmt->bindValue(':status',             GetJsonValue($jsonData, "status", "NOTPLAYED"));
      $stmt->bindValue(':myteamstartpoint',   GetJsonValue($jsonData, "myteamstartpoint", 0));
      $stmt->bindValue(':oppoteamstartpoint', GetJsonValue($jsonData, "oppoteamstartpoint", 0));
      $stmt->bindValue(':myteamcurrpoint',    GetJsonValue($jsonData, "myteamcurrpoint", 0));
      $stmt->bindValue(':oppoteamcurrpoint',  GetJsonValue($jsonData, "oppoteamcurrpoint", 0));
      $stmt->bindValue(':myteamfouls',        GetJsonValue($jsonData, "myteamfouls", 0));
      $stmt->bindValue(':oppoteamfouls',      GetJsonValue($jsonData, "oppoteamfouls", 0));
      $stmt->bindValue(':myteambonus',        GetJsonValue($jsonData, "myteambonus", false) ? 1 : 0);
      $stmt->bindValue(':oppoteambonus',      GetJsonValue($jsonData, "oppoteambonus", false) ? 1 : 0);
      $stmt->bindValue(':timeremaining',      GetJsonValue($jsonData, "timeremaining", 0));
      $stmt->bindValue(':id',                 $quarterId);
      $ok = $stmt->execute();
      return ['ok' => $ok, 'id' => $quarterId, 'error' => $ok ? null : $stmt->errorInfo()[2]];
   }


   // Sincronizzazione dal client (POST, body JSON): {"commands": [ {...}, ... ]}, eseguiti IN ORDINE.
   // Comandi:
   //   {"cmd": "add",        "data": {evento, con clientuid e quarternum}}  -> idempotente sul clientuid
   //   {"cmd": "delete",     "clientuid": "..."}                           -> idempotente (ok anche se non c'è)
   //   {"cmd": "quarter",    "data": {stato del quarto, vedi UpsertQuarter}}
   //   {"cmd": "resetmatch", "matchheaderid": N}                           -> cancella eventi e quarti della partita
   // Ci si ferma al primo comando fallito: "processed" dice quanti sono andati a buon fine (e sono quindi da
   // togliere dalla coda del client), "results" contiene l'esito di ciascuno.
   function SyncCommands($bodyStr)
   {
      global $tbl_matchevent;
      global $tbl_quarter;
      global $pdo;

      ob_start();
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["processed"] = 0;
      $answer["results"] = [];

      $body = json_decode($bodyStr);
      if (($body === null) || (!property_exists($body, "commands")) || (!is_array($body->commands)))
      {
         $httpcode = 400;
         $answer["ok"] = false;
         $answer["message"] = "Body non valido: atteso {\"commands\": [...]}" . " :: " . json_last_error_msg();
      }
      else
      {
         foreach ($body->commands as $command)
         {
            $cmd = GetJsonValue($command, "cmd", "");
            try
            {
               switch ($cmd)
               {
                  case "add":
                     $data = GetJsonValue($command, "data", null);
                     if ($data === null)
                        $res = ['ok' => false, 'error' => "data mancante"];
                     else
                        $res = AddEventFields(ReadEventFields($data));
                     break;
                  case "delete":
                     $stmt = $pdo->prepare("DELETE FROM " . $tbl_matchevent . " WHERE clientuid = :uid");
                     $stmt->bindValue(':uid', GetJsonValue($command, "clientuid", ""));
                     $ok = $stmt->execute();
                     $res = ['ok' => $ok, 'error' => $ok ? null : $stmt->errorInfo()[2]];
                     break;
                  case "quarter":
                     $data = GetJsonValue($command, "data", null);
                     if ($data === null)
                        $res = ['ok' => false, 'error' => "data mancante"];
                     else
                        $res = UpsertQuarter($data);
                     break;
                  case "resetmatch":
                     $mhid = GetJsonValue($command, "matchheaderid", 0);
                     $stmt1 = $pdo->prepare("DELETE FROM " . $tbl_matchevent . " WHERE matchheaderid_link = :mhid");
                     $stmt1->bindValue(':mhid', $mhid);
                     $ok = $stmt1->execute();
                     if ($ok)
                     {
                        $stmt2 = $pdo->prepare("DELETE FROM " . $tbl_quarter . " WHERE matchheaderid_link = :mhid");
                        $stmt2->bindValue(':mhid', $mhid);
                        $ok = $stmt2->execute();
                     }
                     $res = ['ok' => $ok, 'error' => $ok ? null : "Errore cancellando i dati della partita"];
                     break;
                  default:
                     $res = ['ok' => false, 'error' => "Comando sconosciuto: '" . $cmd . "'"];
                     break;
               }
            }
            catch (Exception $e)
            {
               $res = ['ok' => false, 'error' => $e->getMessage()];
            }
            $answer["results"][] = $res;
            if (!$res['ok'])
            {
               $answer["ok"] = false;
               $answer["message"] = "Comando " . $answer["processed"] . " ('" . $cmd . "') fallito: " . $res['error'];
               break;
            }
            $answer["processed"]++;
         }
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
   $operation = GetOperation();
   if (!$operation)
      $operation = "all";

   switch ($method) {
      case "GET":
         switch ($operation) {
            case "all": // returns all elements, optionally filtered by match and/or quarter
               $matchId = GetParameter("match");
               $quarterId = GetParameter("quarter");
               GetAll($matchId, $quarterId);
               break;
            case "count": // returns count of elements for a match
               $matchId = GetParameter("match");
               GetCount($matchId);
               break;
            case "single": // returns a single element if the id is provided
               $elemId = GetParameter("id");
               if ($elemId)
                  GetSingleElement($elemId);
               break;
            case "edit": // modify the element in database (not seq/quarter/match)
               $elemId = GetParameter("id");
               $data = GetParameter("data");
               if ($elemId)
                  EditElement($elemId, $data);
               break;
            case "add": // append a new live event (seq = max+step on that quarter)
               $data = GetParameter("data");
               AddElement($data);
               break;
            case "insert": // backfill: insert an event at a past timeremaining, resequencing as needed
               $data = GetParameter("data");
               InsertBackfillEvent($data);
               break;
            case "delete": // remove an element from database
               $elemId = GetParameter("id");
               if ($elemId)
                  DeleteElement($elemId);
               break;
            case "deletematch": // remove all events related to a match
               $matchheaderid = GetParameter("matchheaderid");
               if ($matchheaderid)
                  DeleteFullMatch($matchheaderid);
               break;
            default:
               $matchId = GetParameter("match");
               $quarterId = GetParameter("quarter");
               GetAll($matchId, $quarterId);
               break;
         }
         break;
      case "OPTIONS":
         // preflight CORS (richiesto dal browser per il POST con Content-Type: application/json)
         http_response_code(204);
         break;
      case "POST":
         if ($operation === "sync")
         {
            SyncCommands(file_get_contents("php://input"));
         }
         else
         {
            $answer["ok"] = false;
            $answer["message"] = "POST supported only for operation=sync";
            $answer["elements"] = [];
            http_response_code(501);
            echo json_encode($answer);
         }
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
