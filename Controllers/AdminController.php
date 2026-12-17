<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/Models/Category.php';
require_once dirname(__DIR__) . '/Models/Report.php';

final class AdminController extends Controller
{
    public function index(): void
    {
        if (!Auth::requireAdmin()) return;
        $user=Auth::currentUser();
        $categories=(new Category())->findVisibleTo((int)$user['id'],true);
        $this->render('admin/index',['categories'=>$categories,'adminCsrfToken'=>Auth::csrfToken()]);
    }

    public function dashboard(): void
    {
        if (!$this->authorize()) return;
        $report = new Report();
        $this->json(['success'=>true,'dashboard'=>$report->dashboard(),'users'=>(new User())->findAllWithTaskStats(),'currentUserId'=>(int)Auth::currentUser()['id']]);
    }

    public function tasks(): void
    {
        if (!$this->authorize()) return;
        $id=filter_var($_GET['user_id']??null,FILTER_VALIDATE_INT);
        $user=$id ? (new User())->findById((int)$id) : null;
        if (!$user) { $this->json(['error'=>'User not found.'],404); return; }
        $this->json(['success'=>true,'user'=>['id'=>(int)$user['id'],'name'=>$user['name']], 'tasks'=>(new Report())->tasksForUser((int)$id)]);
    }

    public function report(): void
    {
        if (!$this->authorize()) return;
        [$from,$to,$error]=$this->dateRange($_GET['from']??null,$_GET['to']??null);
        if ($error) { $this->json(['error'=>$error],422); return; }
        $report = new Report();
        $rows=$report->tasksForRange($from,$to);
        $this->json(['success'=>true,'count'=>count($rows),'accounts'=>count(array_unique(array_column($rows,'user_email'))),'rows'=>$rows]);
    }

    public function createUser(): void
    {
        if (!$this->authorizeWrite()) return;
        $v=new Validator(); $name=$v->requiredString($_POST['name']??null,'Name',1,100); $email=$v->email($_POST['email']??null);
        $password=$v->password($_POST['password']??null); $role=$this->role($_POST['role']??null);
        if($v->hasErrors()||$role===null){$this->json(['error'=>$v->firstError()??'Choose a valid account role.'],422);return;}
        try {$id=(new User())->createByAdmin($name,$email,password_hash($password,PASSWORD_DEFAULT),$role);}
        catch(PDOException $e){if($e->getCode()==='23000'){$this->json(['error'=>'That email address is already registered.'],409);return;} error_log('Admin create user: '.$e->getMessage());$this->json(['error'=>'Account could not be created.'],503);return;}
        $this->json(['success'=>true,'id'=>$id,'message'=>'Account created.']);
    }

    public function updateUser(): void
    {
        if (!$this->authorizeWrite()) return;
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT); $model=new User(); $target=$id ? $model->findById((int)$id):null;
        if(!$target){$this->json(['error'=>'User not found.'],404);return;}
        $v=new Validator(); $name=$v->requiredString($_POST['name']??null,'Name',1,100); $email=$v->email($_POST['email']??null); $role=$this->role($_POST['role']??null);
        $passwordRaw=$_POST['password']??''; $password=null;
        if($passwordRaw!=='') $password=$v->password($passwordRaw);
        if($v->hasErrors()||$role===null){$this->json(['error'=>$v->firstError()??'Choose a valid account role.'],422);return;}
        $current=Auth::currentUser();
        if((int)$current['id']===(int)$id && ($role!=='admin'||!(bool)$target['is_active'])){$this->json(['error'=>'You cannot remove administrator access from your own active account.'],409);return;}
        if($target['role']==='admin' && $role!=='admin' && (bool)$target['is_active'] && $model->countAdmins()<=1){$this->json(['error'=>'At least one active administrator must remain.'],409);return;}
        try{$model->updateByAdmin((int)$id,$name,$email,$role); if($password!==null)$model->updatePassword((int)$id,password_hash($password,PASSWORD_DEFAULT));}
        catch(PDOException $e){if($e->getCode()==='23000'){$this->json(['error'=>'That email address is already registered.'],409);return;}error_log('Admin update user: '.$e->getMessage());$this->json(['error'=>'Account could not be updated.'],503);return;}
        $this->json(['success'=>true,'message'=>'Account updated.']);
    }

    public function setActive(): void
    {
        if (!$this->authorizeWrite()) return;
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT); $active=filter_var($_POST['active']??null,FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE); $model=new User(); $target=$id?$model->findById((int)$id):null;
        if(!$target||$active===null){$this->json(['error'=>'Invalid account or status.'],422);return;}
        $current=Auth::currentUser();
        if((int)$current['id']===(int)$id&&!$active){$this->json(['error'=>'You cannot deactivate your own account.'],409);return;}
        if($target['role']==='admin'&&!$active&&(bool)$target['is_active']&&$model->countAdmins()<=1){$this->json(['error'=>'At least one active administrator must remain.'],409);return;}
        $model->updateActive((int)$id,$active); $this->json(['success'=>true]);
    }

    public function deleteUser(): void
    {
        if (!$this->authorizeWrite()) return;
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT); $model=new User(); $target=$id?$model->findById((int)$id):null;
        if(!$target){$this->json(['error'=>'User not found.'],404);return;}
        $current=Auth::currentUser();
        if((int)$current['id']===(int)$id){$this->json(['error'=>'You cannot delete your own active account.'],409);return;}
        if($target['role']==='admin'&&(bool)$target['is_active']&&$model->countAdmins()<=1){$this->json(['error'=>'At least one active administrator must remain.'],409);return;}
        $model->deleteAccount((int)$id); $this->json(['success'=>true,'message'=>'Account and owned data deleted.']);
    }

    private function authorize(): bool { return Auth::requireAdmin(); }
    private function authorizeWrite(): bool
    {
        if(!Auth::requireAdmin())return false;
        if(!Auth::verifyCsrf($_POST['_csrf']??null)){$this->json(['error'=>'Your session token is invalid. Refresh the page and try again.'],419);return false;}
        return true;
    }
    private function role(mixed $role): ?string { return is_string($role)&&in_array($role,['user','admin'],true)?$role:null; }
    private function dateRange(mixed $from,mixed $to): array
    {
        foreach(['from'=>$from,'to'=>$to] as $label=>$value){if($value!==null&&$value!==''&&(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)||!DateTimeImmutable::createFromFormat('!Y-m-d',$value)))return [null,null,'Enter valid report dates.'];}
        $from=$from?:null;$to=$to?:null;if($from&&$to&&$from>$to)return [null,null,'The start date must be on or before the end date.'];return [$from,$to,null];
    }
    private function json(array $data,int $status=200): void { http_response_code($status);header('Content-Type: application/json; charset=UTF-8');echo json_encode($data,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_THROW_ON_ERROR); }
}
