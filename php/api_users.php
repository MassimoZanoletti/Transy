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


   function GetAll()
   {
      global $tbl_users;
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
                               thetbl.password,
                               thetbl.ruolo_desc,
                               thetbl.ruolo_attrib
                           FROM
                               " . $tbl_users . " thetbl
               ";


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


   function GetCount()
   {
      global $tbl_users;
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
                               thetbl.password,
                               thetbl.ruolo_desc,
                               thetbl.ruolo_attrib
                           FROM
                               " . $tbl_users . " thetbl
               ";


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
      global $tbl_users;
      global $pdo;
      $httpcode = 200;

      ob_start();
      $query = "
                           SELECT
                               thetbl.id,
                               thetbl.nome,
                               thetbl.password,
                               thetbl.ruolo_desc,
                               thetbl.ruolo_attrib
                           FROM
                               " . $tbl_users . " thetbl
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
                        $password,
                        $ruolo_desc,
                        $ruolo_attrib)
   {
      $httpcode = 200;

      ob_start();
      $httpcode = 0;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      {
         global $tbl_users;
         global $pdo;

         $query = "UPDATE
                              " . $tbl_users . "
                            SET
                               nome = :nome,
                               password = :password,
                               ruolo_desc = :ruolo_desc,
                               ruolo_attrib = :ruolo_attrib
                            WHERE
                              id = :id
                              ";
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':id',             $elementId);
         $stmt->bindParam(':nome',           $nome);
         $stmt->bindParam(':password',       $password);
         $stmt->bindParam(':ruolo_desc',     $ruolo_desc);
         $stmt->bindParam(':ruolo_attrib',   $ruolo_attrib);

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
                       $password,
                       $ruolo_desc,
                       $ruolo_attrib)
   {
      ob_start();
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      {
         global $tbl_users;
         global $pdo;

         $query = "INSERT INTO
                           " . $tbl_users . " (
                               nome,
                               password,
                               ruolo_desc,
                               ruolo_attrib
                           )
                         VALUES (
                               :nome,
                               :password,
                               :ruolo_desc,
                               :ruolo_attrib
                           )
                           ";
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':nome',           $nome);
         $stmt->bindParam(':password',       $password);
         $stmt->bindParam(':ruolo_desc',     $ruolo_desc);
         $stmt->bindParam(':ruolo_attrib',   $ruolo_attrib);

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
      global $tbl_users;
      global $pdo;

      ob_start();
      $query = "
                 DELETE FROM 
                    " . $tbl_users . " 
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


   // verifica le credenziali di login: restituisce l'utente con i campi che si aspetta IDSUser (Angular)
   function CheckUser($nome,
                      $password)
   {
      global $tbl_users;
      global $pdo;
      $httpcode = 200;

      ob_start();
      // BINARY: la password deve rispettare maiuscole/minuscole (la collation del db non lo fa)
      $query = "
                           SELECT
                               thetbl.id,
                               thetbl.nome,
                               thetbl.password,
                               thetbl.ruolo_desc,
                               thetbl.ruolo_attrib
                           FROM
                               " . $tbl_users . " thetbl
                           WHERE
                              thetbl.nome = :nome
                              AND BINARY thetbl.password = :password
                           LIMIT 1
                              ";

      $answer["ok"] = false;
      $answer["message"] = "";
      $answer["elements"] = null;
      try
      {
         $stmt = $pdo->prepare($query);
         $stmt->bindValue(':nome', $nome);
         $stmt->bindValue(':password', $password);
         if ($stmt->execute())
         {
            $element = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($element)
            {
               $answer["ok"] = true;
               $answer["elements"] = [
                  "id"        => (int)$element["id"],
                  "nome"      => $element["nome"],
                  "password"  => $element["password"],
                  "ruolo"     => $element["ruolo_desc"],
                  "ruolo_id"  => (int)$element["ruolo_attrib"],
                  "attributo" => (int)$element["ruolo_attrib"]
               ];
            }
            else
            {
               // credenziali errate: risposta 200 con ok=false, così il client non la tratta come errore di rete
               $answer["message"] = "Nome utente o password errati";
            }
         }
         else
         {
            $httpcode = 500;
            $answer["message"] = "Error executing query on table.";
         }
      }
      catch (Exception $e)
      {
         $httpcode = 500;
         $answer["message"] = "Exception executing query on table: " . $e->getMessage();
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
               GetAll();
               break;
            case "count": // returns all elements
               GetCount ();
               break;
            case "single": // returns a single element if the id is provided
               $elemId = GetParameter("id");
               if ($elemId)
                  GetSingleElement($elemId);
               break;
            case "edit": // modify the element in database
               $elemId = GetParameter("id");
               $nome = GetParameter("nome");
               $password = GetParameter("password");
               $ruolo_desc = GetParameter("ruolo_desc");
               $ruolo_attrib = GetParameter("ruolo_attrib");
               if ($elemId)
                  EditElement($elemId, $nome, $password, $ruolo_desc, $ruolo_attrib);
               break;
            case "add": // add a new element in database
               $nome = GetParameter("nome");
               $password = GetParameter("password");
               $ruolo_desc = GetParameter("ruolo_desc");
               $ruolo_attrib = GetParameter("ruolo_attrib");
               AddElement($nome, $password, $ruolo_desc, $ruolo_attrib);
               break;
            case "check": // verify login credentials
               $nome = GetParameter("nome");
               $password = GetParameter("password");
               if (($nome === null) || ($password === null) || ($nome === "") || ($password === ""))
               {
                  $answer["ok"] = false;
                  $answer["message"] = "Nome utente o password mancanti";
                  $answer["elements"] = null;
                  echo json_encode($answer);
               }
               else
                  CheckUser($nome, $password);
               break;
            case "delete": // remove an element from database
               $elemId = GetParameter("id");
               if ($elemId)
                  DeleteElement($elemId);
               break;
            default:
               GetAll();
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
