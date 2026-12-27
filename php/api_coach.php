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


   function GetAll($team)
   {
      global $tbl_coach;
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
                      thetbl.teamid_link
                  FROM
                      " . $tbl_coach . " thetbl
               ";

      if ($team !== null)
      {
         $where_clauses[] = "thetbl.teamid_link = :teamid_link";
         $bind_params[':teamid_link'] = $team;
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


   function GetCount($team)
   {
      global $tbl_coach;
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
                               thetbl.teamid_link
                           FROM
                               " . $tbl_coach . " thetbl
               ";

      if ($team !== null)
      {
         $where_clauses[] = "thetbl.teamid_link = :teamid_link";
         $bind_params[':teamid_link'] = $team;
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


   function GetSingleElement($elementId,
                             $output)
   {
      global $tbl_coach;
      global $pdo;
      $httpcode = 200;

      ob_start();
      $query = "
                           SELECT
                               thetbl.id,
                               thetbl.nome,
                               thetbl.teamid_link
                           FROM
                               " . $tbl_coach . " thetbl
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
      if ($output == true)
         echo json_encode($answer);
      ob_end_flush();
      flush();
      if ($output == false)
         return $answer;
   }


   function EditElement($elementId,
                        $nome,
                        $teamid_link,
                        $output)
   {
      $httpcode = 200;

      ob_start();
      $httpcode = 0;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      {
         global $tbl_coach;
         global $pdo;

         $answer["message"] = "EDIT " . $nome;

         $query = "UPDATE
                              " . $tbl_coach . "
                            SET
                               nome = :nome,
                               teamid_link = :teamid_link
                            WHERE
                              id = :id
                              ";
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':id',             $elementId);
         $stmt->bindParam(':nome',           $nome);
         $stmt->bindParam(':teamid_link',   $teamid_link);

         try
         {
            if ($stmt->execute())
            {
               // tutto ok
               $answer = GetSingleElement($elementId, false);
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
      if ($output == true)
         echo json_encode($answer);
      ob_end_flush();
      flush();
      if ($output == false)
         return $answer;
   }


   function AddElement($nome,
                       $teamid_link,
                       $output)
   {
      ob_start();
      $httpcode = 200;
      $answer["ok"] = true;
      $answer["message"] = "";
      $answer["elements"] = [];
      {
         global $tbl_coach;
         global $pdo;

         $answer["message"] = "ADD " . $nome;

         $query = "INSERT INTO
                           " . $tbl_coach . " (
                               nome,
                               teamid_link
                           )
                         VALUES (
                               :nome,
                               :teamid_link
                           )
                           ";
         $stmt = $pdo->prepare($query);
         $stmt->bindParam(':nome',           $nome);
         $stmt->bindParam(':teamid_link',   $teamid_link);

         try
         {
            if ($stmt->execute())
            {
               // tutto ok
               $last_insert_id = $pdo->lastInsertId();
               $answer = GetSingleElement($last_insert_id, false);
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
      if ($output == true)
         echo json_encode($answer);
      ob_end_flush();
      flush();
      if ($output == false)
         return $answer;
   }


   function AddOrEditCoach ($nome,
                            $teamid_link)
   {
      global $tbl_coach;
      global $pdo;
      $where_clauses = [];
      $bind_params = [];
      $risMessage = "";
      $httpcode = 200;

      //echo "GetAll\n";
      //$step1 = new DateTime();
      //$risMessage = $risMessage . "(01)" . $step1->format("H:i:s.u") . "--";
      ob_start();
      // Cerco se è già presente un elemento "simile" per quel team
      $query = "
               SELECT
                   thetbl.id,
                   thetbl.nome,
                   thetbl.teamid_link
               FROM
                   " . $tbl_coach . " thetbl
               ";

      if ($teamid_link !== null)
      {
         if ($nome != "")
         {
            $where_clauses[] = "(thetbl.teamid_link = :teamid_link) AND ((LOWER(thetbl.nome) LIKE LOWER(:nome_pattern_db)) OR (LOWER(:nome_pattern_search) LIKE CONCAT(LOWER(thetbl.nome), '%')))";
            $bind_params[':teamid_link'] = $teamid_link;
            $bind_params[':nome_pattern_db'] = $nome . '%';
            $bind_params[':nome_pattern_search'] = $nome;
         }
         else
         {
            $where_clauses[] = "thetbl.teamid_link = :teamid_link";
            $bind_params[':teamid_link'] = $teamid_link;
         }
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
      if ($httpcode == 200)
      {
         try
         {
            if ($answer["elements"] == [])
            {
               // non ci sono elementi "simili", quindi lo devo aggiungere
               $answer = AddElement($nome, $teamid_link, false);
            }
            else
            {
               // ho trovato elementi "simili" e quindi faccio un edit
               $answer = EditElement($answer["elements"][0]["id"], $nome, $teamid_link, false);
            }
         }
         catch (Exception $e)
         {
            $answer["ok"] = false;
            $risMessage = $risMessage . "Exception executing Add or Edit on table: " . $e->getMessage();
            $answer["elements"] = [];
            $httpcode = 500;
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
      global $tbl_coach;
      global $pdo;

      ob_start();
      $query = "
                 DELETE FROM 
                    " . $tbl_coach . " 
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
               $team = GetParameter("team");
               GetAll($team);
               break;
            case "count": // returns all elements
               $team = GetParameter("team");
               GetCount ($team);
               break;
            case "single": // returns a single element if the id is provided
               $elemId = GetParameter("id");
               if ($elemId)
                  GetSingleElement($elemId, true);
               break;
            case "edit": // modify the element in database
               $elemId = GetParameter("id");
               $nome = GetParameter("nome");
               $teamid_link = GetParameter("teamid_link");
               if ($elemId)
                  EditElement($elemId, $nome, $teamid_link, true);
               break;
            case "add": // add a new element in database
               $nome = GetParameter("nome");
               $teamid_link = GetParameter("teamid_link");
               AddElement($nome, $teamid_link, true);
               break;
            case "addoredit": // add a new element in database
               $nome = GetParameter("nome");
               $teamid_link = GetParameter("teamid_link");
               AddOrEditCoach($nome, $teamid_link);
               break;
            case "delete": // remove an element from database
               $elemId = GetParameter("id");
               if ($elemId)
                  DeleteElement($elemId);
               break;
            default:
               $team = GetParameter("team");
               GetAll($team);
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
