<?php
   // Log delle operazioni (login, logout, errori) scritto dal client Transy e consultato dagli amministratori.
   //   GET ?operation=add&userid=..&username=..&op=..&parameters=..[&timecode=AAAA-MM-GG HH:MM:SS]
   //       aggiunge una riga; data/ora del server (ora italiana), oppure quella passata dal client per le righe
   //       rimaste in attesa mentre era offline
   //   GET ?operation=all[&limit=N]                                    righe più recenti per prime (default 1000, max 5000)
   //   GET ?operation=countold[&months=N]                              quante righe sono più vecchie di N mesi (default 6)
   //   GET ?operation=deleteold[&months=N]                             cancella le righe più vecchie di N mesi (default 6)


   header("Content-Type: application/json; charset=UTF-8");
   header("Access-Control-Allow-Origin: *");
   header("Access-Control-Allow-Credentials: true");
   header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
   header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
   header("Access-Control-Max-Age: 3600");

   include './database.php';


   function GetOperation()
   {
      return isset ($_GET["operation"]) ? $_GET["operation"] : "";
   }


   function GetParameter($paramName)
   {
      return isset ($_GET[$paramName]) ? $_GET[$paramName] : null;
   }


   // primi $max caratteri di un testo UTF-8 (senza dipendere dall'estensione mbstring)
   function Tronca($testo, $max)
   {
      $testo = (string)($testo ?? "");
      if (preg_match('/^.{0,' . $max . '}/us', $testo, $m))
         return $m[0];
      return substr($testo, 0, $max);      // non è UTF-8 valido: taglio a byte
   }


   function Rispondi($httpcode, $answer)
   {
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function GetAll($limit)
   {
      global $tbl_log;
      global $pdo;
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

      ob_start();
      $limit = (int)$limit;
      if ($limit <= 0)
         $limit = 1000;
      if ($limit > 5000)
         $limit = 5000;
      $query = "
                           SELECT
                               thetbl.id,
                               thetbl.timecode,
                               thetbl.userid,
                               thetbl.username,
                               thetbl.operation,
                               thetbl.parameters
                           FROM
                               " . $tbl_log . " thetbl
                           ORDER BY thetbl.id DESC
                           LIMIT " . $limit;
      try
      {
         $stmt = $pdo->prepare($query);
         if ($stmt->execute())
            $answer["elements"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
         else
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = "Error executing query on table.";
         }
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["ok"] = false;
         $answer["message"] = "Exception executing query on table: " . $e->getMessage();
      }
      Rispondi($httpcode, $answer);
   }


   // limite per le righe "vecchie": adesso (ora italiana) meno N mesi, nel formato di timecode (il confronto tra
   // stringhe AAAA-MM-GG HH:MM:SS segue l'ordine cronologico)
   function LimiteVecchie($months)
   {
      $months = (int)($months ?? 6);
      if ($months < 1)
         $months = 6;
      date_default_timezone_set('Europe/Rome');
      return date('Y-m-d H:i:s', strtotime("-" . $months . " months"));
   }


   function CountOld($months)
   {
      global $tbl_log;
      global $pdo;
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

      ob_start();
      $limite = LimiteVecchie($months);
      try
      {
         $stmt = $pdo->prepare("SELECT COUNT(*) FROM " . $tbl_log . " WHERE timecode < :limite");
         $stmt->bindParam(':limite', $limite);
         $stmt->execute();
         $answer["elements"] = ["count" => (int)$stmt->fetchColumn(), "limite" => $limite];
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["ok"] = false;
         $answer["message"] = "Exception executing query on table: " . $e->getMessage();
      }
      Rispondi($httpcode, $answer);
   }


   function DeleteOld($months)
   {
      global $tbl_log;
      global $pdo;
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

      ob_start();
      $limite = LimiteVecchie($months);
      try
      {
         $stmt = $pdo->prepare("DELETE FROM " . $tbl_log . " WHERE timecode < :limite");
         $stmt->bindParam(':limite', $limite);
         $stmt->execute();
         $answer["elements"] = ["deleted" => $stmt->rowCount(), "limite" => $limite];
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["ok"] = false;
         $answer["message"] = "Exception executing query on table: " . $e->getMessage();
      }
      Rispondi($httpcode, $answer);
   }


   function AddElement($userid,
                       $username,
                       $operation,
                       $parameters,
                       $timecode)
   {
      global $tbl_log;
      global $pdo;
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];

      ob_start();
      // colonne NOT NULL e di lunghezza fissa: valori mancanti vuoti, testi troppo lunghi troncati
      date_default_timezone_set('Europe/Rome');
      if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string)($timecode ?? "")))
         $timecode = date('Y-m-d H:i:s');
      $userid     = (int)($userid ?? 0);
      $username   = Tronca($username, 50);
      $operation  = Tronca($operation, 50);
      $parameters = Tronca($parameters, 255);

      $query = "INSERT INTO
                        " . $tbl_log . " (
                            timecode,
                            userid,
                            username,
                            operation,
                            parameters
                        )
                      VALUES (
                            :timecode,
                            :userid,
                            :username,
                            :operation,
                            :parameters
                        )
                        ";
      try
      {
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':timecode',   $timecode);
         $stmt->bindParam(':userid',     $userid, PDO::PARAM_INT);
         $stmt->bindParam(':username',   $username);
         $stmt->bindParam(':operation',  $operation);
         $stmt->bindParam(':parameters', $parameters);
         if ($stmt->execute())
            $answer["elements"] = ["id" => (int)$pdo->lastInsertId()];
         else
         {
            $httpcode = 500;
            $answer["ok"] = false;
            $answer["message"] = "Error executing query on table.";
         }
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["ok"] = false;
         $answer["message"] = "Exception executing query on table: " . $e->getMessage();
      }
      Rispondi($httpcode, $answer);
   }


   $method = $_SERVER['REQUEST_METHOD'];
   $operation = GetOperation();

   switch ($method) {
      case "OPTIONS":
         http_response_code(204);
         break;
      case "GET":
         switch ($operation) {
            case "add":
               AddElement(GetParameter("userid"), GetParameter("username"), GetParameter("op"), GetParameter("parameters"), GetParameter("timecode"));
               break;
            case "countold":
               CountOld(GetParameter("months"));
               break;
            case "deleteold":
               DeleteOld(GetParameter("months"));
               break;
            case "all":
            default:
               GetAll(GetParameter("limit"));
               break;
         }
         break;
      default:
         $answer["ok"] = false;
         $answer["message"] = "Command not supported: '" . $method . "': use GET instead";
         $answer["elements"] = [];
         http_response_code(501);
         echo json_encode($answer);
         break;
   }
?>
