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


   function GetAll($champ)
   {
      global $tbl_phase;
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
                               thetbl.nome,
                               thetbl.abbrev,
                               thetbl.exportfolder,
                               thetbl.champid_link
                           FROM
                               " . $tbl_phase . " thetbl
               ";

      if ($champ !== null)
      {
         $where_clauses[] = "thetbl.champid_link = :champid_link";
         $bind_params[':champid_link'] = $champ;
      }


      if (!empty($where_clauses))
      {
         $query .= " WHERE " . implode(" AND ", $where_clauses);
      }

      $query .= " ORDER BY thetbl.id";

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


   function GetCount($champ)
   {
      global $tbl_phase;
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
                               thetbl.nome,
                               thetbl.abbrev,
                               thetbl.exportfolder,
                               thetbl.champid_link
                           FROM
                               " . $tbl_phase . " thetbl
               ";

      if ($champ !== null)
      {
         $where_clauses[] = "thetbl.champid_link = :champid_link";
         $bind_params[':champid_link'] = $champ;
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
      global $tbl_phase;
      global $pdo;
      $httpcode = 200;

      ob_start();
      $query = "
                           SELECT
                               thetbl.id,
                               thetbl.nome,
                               thetbl.abbrev,
                               thetbl.exportfolder,
                               thetbl.champid_link
                           FROM
                               " . $tbl_phase . " thetbl
                           WHERE
                              thetbl.id = :id
                           ORDER BY
                              thetbl.id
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
                        $nome,
                        $abbrev,
                        $exportfolder,
                        $champid_link)
   {
      $httpcode = 200;

      ob_start();
      $httpcode = 0;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      {
         global $tbl_phase;
         global $pdo;

         $query = "UPDATE
                              " . $tbl_phase . "
                            SET
                               nome = :nome,
                               abbrev = :abbrev,
                               exportfolder = :exportfolder,
                               champid_link = :champid_link
                            WHERE
                              id = :id
                              ";
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':id',             $elementId);
         $stmt->bindParam(':nome',           $nome);
         $stmt->bindParam(':abbrev',       $abbrev);
         $stmt->bindParam(':exportfolder',       $exportfolder);
         $stmt->bindParam(':champid_link',   $champid_link);

         try
         {
            if ($stmt->execute()) {
               // tutto ok
            } else {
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
      }
      header('Content-Type: application/json');
      header('Connection: close');
      http_response_code($httpcode);
      echo json_encode($answer);
      ob_end_flush();
      flush();
   }


   function AddElement($nome,
                       $abbrev,
                       $exportfolder,
                       $champid_link)
   {
      ob_start();
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      {
         global $tbl_phase;
         global $pdo;

         $query = "INSERT INTO
                           " . $tbl_phase . " (
                               nome,
                               abbrev,
                               exportfolder,
                               champid_link
                           )
                         VALUES (
                               :nome,
                               :abbrev,
                               :exportfolder,
                               :champid_link
                           )
                           ";
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':nome',           $nome);
         $stmt->bindParam(':abbrev',       $abbrev);
         $stmt->bindParam(':exportfolder',       $exportfolder);
         $stmt->bindParam(':champid_link',   $champid_link);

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
      global $tbl_phase;
      global $pdo;

      ob_start();
      $query = "
                 DELETE FROM 
                    " . $tbl_phase . " 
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
               $champ = GetParameter("champ");
               GetAll($champ);
               break;
            case "count": // returns all elements
               $champ = GetParameter("champ");
               GetCount ($champ);
               break;
            case "single": // returns a single element if the id is provided
               $elemId = GetParameter("id");
               if ($elemId)
                  GetSingleElement($elemId);
               break;
            case "edit": // modify the element in database
               $elemId = GetParameter("id");
               $nome = GetParameter("nome");
               $abbrev = GetParameter("abbrev");
               $exportfolder = GetParameter("exportfolder");
               $champid_link = GetParameter("champid_link");
               if ($elemId)
                  EditElement($elemId, $nome, $abbrev, $exportfolder, $champid_link);
               break;
            case "add": // add a new element in database
               $nome = GetParameter("nome");
               $abbrev = GetParameter("abbrev");
               $exportfolder = GetParameter("exportfolder");
               $champid_link = GetParameter("champid_link");
               AddElement($nome, $abbrev, $exportfolder, $champid_link);
               break;
            case "delete": // remove an element from database
               $elemId = GetParameter("id");
               if ($elemId)
                  DeleteElement($elemId);
               break;
            default:
               $champ = GetParameter("champ");
               GetAll($champ);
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
