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


   function GetAll($matchRosterId)
   {
      global $tbl_matchroster;
      global $tbl_player;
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
                      thetbl.matchheaderid_link,
                      thetbl.playerid_link,
                      thetbl.playnumber,
                      thetbl.capitano,
                      thetbl.ismyteam,
                      thetbl.quintetto,
                      thetbl.dbgmatch,
                      thetbl.dbgplayer,
                      thetbl.type,
                      tblpla.nomedisp as playername_lk
                  FROM
                      " . $tbl_matchroster . " thetbl
                  LEFT JOIN
                      " . $tbl_player . " tblpla ON thetbl.playerid_link = tblpla.id
               ";

      if ($matchRosterId !== null)
      {
         $where_clauses[] = "thetbl.matchheaderid_link = :matchid_link";
         $bind_params[':matchid_link'] = $matchRosterId;
      }


      if (!empty($where_clauses))
      {
         $query .= " WHERE " . implode(" AND ", $where_clauses);
      }

      $query .= " ORDER BY thetbl.playnumber, thetbl.id";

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


   function GetCount($matchRosterId)
   {
      global $tbl_matchroster;
      global $tbl_player;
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
                      thetbl.matchheaderid_link,
                      thetbl.playerid_link,
                      thetbl.playnumber,
                      thetbl.capitano,
                      thetbl.ismyteam,
                      thetbl.quintetto,
                      thetbl.dbgmatch,
                      thetbl.dbgplayer,
                      thetbl.type,
                      tblpla.nomedisp as playername_lk
                  FROM
                      " . $tbl_matchroster . " thetbl
                  LEFT JOIN
                      " . $tbl_player . " tblpla ON thetbl.playerid_link = tblpla.id
               ";

      if ($matchRosterId !== null)
      {
         $where_clauses[] = "thetbl.matchheaderid_link = :matchid_link";
         $bind_params[':matchid_link'] = $matchRosterId;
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
      global $tbl_matchroster;
      global $tbl_player;
      global $pdo;
      $httpcode = 200;

      ob_start();
      $query = "
                  SELECT
                      thetbl.id,
                      thetbl.matchheaderid_link,
                      thetbl.playerid_link,
                      thetbl.playnumber,
                      thetbl.capitano,
                      thetbl.ismyteam,
                      thetbl.quintetto,
                      thetbl.dbgmatch,
                      thetbl.dbgplayer,
                      thetbl.type,
                      tblpla.nomedisp as playername_lk
                  FROM
                      " . $tbl_matchroster . " thetbl
                  LEFT JOIN
                      " . $tbl_player . " tblpla ON thetbl.playerid_link = tblpla.id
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

      {
         global $tbl_matchroster;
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
            $matchheaderid_link  = GetJsonValue($jsonData, "matchheaderid_link", 0);
            $playerid_link       = GetJsonValue($jsonData, "playerid_link", 0);
            $playnumber          = GetJsonValue($jsonData, "playnumber", "");
            $capitano            = GetJsonValue($jsonData, "capitano", false);
            $ismyteam            = GetJsonValue($jsonData, "ismyteam", false);
            $quintetto           = GetJsonValue($jsonData, "quintetto", false);
            $dbgmatch            = GetJsonValue($jsonData, "dbgmatch", "");
            $dbgplayer           = GetJsonValue($jsonData, "dbgplayer", "");
            $type                = GetJsonValue($jsonData, "type", "");

            $query = "UPDATE
                        " . $tbl_matchroster . "
                      SET
                        matchheaderid_link  = :matchheaderid_link,
                        playerid_link       = :playerid_link,
                        playnumber          = :playnumber,
                        capitano            = :capitano,
                        ismyteam            = :ismyteam,
                        quintetto           = :quintetto,
                        dbgmatch            = :dbgmatch,
                        dbgplayer           = :dbgplayer,
                        type                = :type
                      WHERE
                        id = :id
                        ";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':id',                   $elementId         );
            $stmt->bindParam(':matchheaderid_link',   $matchheaderid_link);
            $stmt->bindParam(':playerid_link',        $playerid_link     );
            $stmt->bindParam(':playnumber',           $playnumber        );
            $stmt->bindParam(':capitano',             $capitano          );
            $stmt->bindParam(':ismyteam',             $ismyteam          );
            $stmt->bindParam(':quintetto',            $quintetto         );
            $stmt->bindParam(':dbgmatch',             $dbgmatch          );
            $stmt->bindParam(':dbgplayer',            $dbgplayer         );
            $stmt->bindParam(':type',                 $type              );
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

      {
         global $tbl_matchroster;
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
            $matchheaderid_link  = GetJsonValue($jsonData, "matchheaderid_link", 0);
            $playerid_link       = GetJsonValue($jsonData, "playerid_link", 0);
            $playnumber          = GetJsonValue($jsonData, "playnumber", "");
            $capitano            = GetJsonValue($jsonData, "capitano", false);
            $ismyteam            = GetJsonValue($jsonData, "ismyteam", false);
            $quintetto           = GetJsonValue($jsonData, "quintetto", false);
            $dbgmatch            = GetJsonValue($jsonData, "dbgmatch", "");
            $dbgplayer           = GetJsonValue($jsonData, "dbgplayer", "");
            $type                = GetJsonValue($jsonData, "type", "");

            $query = "INSERT INTO
                        " . $tbl_matchroster . " (
                           matchheaderid_link,
                           playerid_link,     
                           playnumber,        
                           capitano,          
                           ismyteam,          
                           quintetto,
                           dbgmatch,          
                           dbgplayer,
                           type
                           )      
                         VALUES (
                           :matchheaderid_link,                        
                           :playerid_link,     
                           :playnumber,        
                           :capitano,          
                           :ismyteam,          
                           :quintetto,         
                           :dbgmatch,          
                           :dbgplayer,         
                           :type               
                        )
                        ";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':matchheaderid_link',   $matchheaderid_link);
            $stmt->bindParam(':playerid_link',        $playerid_link     );
            $stmt->bindParam(':playnumber',           $playnumber        );
            $stmt->bindParam(':capitano',             $capitano          );
            $stmt->bindParam(':ismyteam',             $ismyteam          );
            $stmt->bindParam(':quintetto',            $quintetto         );
            $stmt->bindParam(':dbgmatch',             $dbgmatch          );
            $stmt->bindParam(':dbgplayer',            $dbgplayer         );
            $stmt->bindParam(':type',                 $type              );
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
      global $tbl_matchroster;
      global $pdo;

      ob_start();
      $query = "
                 DELETE FROM 
                    " . $tbl_matchroster . " 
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


   function DeleteFullRoster($matchHeaderId,
                             $myteam)
   {
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      global $tbl_matchroster;
      global $pdo;

      ob_start();
      $myTeamQuery = "";
      if ($myteam)
         $whereclausole = "matchheaderid_link = :mhid AND ismyteam = :myteam";
      else
         $whereclausole = "matchheaderid_link = :mhid";
      $query = "
                 DELETE FROM 
                    " . $tbl_matchroster . " 
                 WHERE " . $whereclausole;
      $stmt = $pdo->prepare($query);
      $stmt->bindParam(':mhid', $matchHeaderId);
      if ($myteam)
         $stmt->bindParam(':myteam', $myteam);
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
               $matchId = GetParameter("match");
               GetAll($matchId);
               break;
            case "count": // returns all elements
               $matchId = GetParameter("match");
               GetCount ($matchId);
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
            case "deleteroster": // remove all elements realetd to a match
               $matchheaderid = GetParameter("matchheaderid");
               $myteam = GetParameter("myteam");
               if ($matchheaderid)
                  DeleteFullRoster($matchheaderid, $myteam);
               break;
            default:
               $matchId = GetParameter("match");
               GetAll($matchId);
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
