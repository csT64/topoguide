<?php

namespace app\commands;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use app\models\User;

class UserController extends Controller
{
    public $defaultAction = 'list';

    /**
     * Liste tous les comptes.
     */
    public function actionList(): int
    {
        $users = User::find()->orderBy('id')->all();
        if (!$users) {
            $this->stdout("Aucun compte trouvé.\n");
            return ExitCode::OK;
        }

        $this->stdout(sprintf("%-4s  %-24s  %-32s  %s\n", 'ID', 'Username', 'Email', 'Statut'));
        $this->stdout(str_repeat('-', 80) . "\n");
        foreach ($users as $u) {
            $statut = $u->status === User::STATUS_ACTIVE ? 'actif' : 'désactivé';
            $this->stdout(sprintf("%-4d  %-24s  %-32s  %s\n", $u->id, $u->username, $u->email, $statut));
        }
        return ExitCode::OK;
    }

    /**
     * Crée un nouveau compte administrateur.
     *
     * @param string $username
     * @param string $email
     * @param string $password
     */
    public function actionCreate(string $username, string $email, string $password): int
    {
        if (User::findOne(['username' => $username])) {
            $this->stderr("Erreur : le nom d'utilisateur « $username » existe déjà.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        if (User::findOne(['email' => $email])) {
            $this->stderr("Erreur : l'adresse email « $email » est déjà utilisée.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $user = new User();
        $user->username = $username;
        $user->email    = $email;
        $user->status   = User::STATUS_ACTIVE;
        $user->setPassword($password);
        $user->generateAuthKey();

        if (!$user->save()) {
            $this->stderr("Erreur lors de la création :\n");
            foreach ($user->errors as $field => $errors) {
                foreach ($errors as $msg) {
                    $this->stderr("  $field : $msg\n");
                }
            }
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout("Compte créé (id={$user->id}) : $username <$email>\n");
        return ExitCode::OK;
    }

    /**
     * Change le mot de passe d'un compte existant.
     *
     * @param string $username
     * @param string $password
     */
    public function actionPassword(string $username, string $password): int
    {
        $user = User::findOne(['username' => $username]);
        if (!$user) {
            $this->stderr("Erreur : utilisateur « $username » introuvable.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $user->setPassword($password);
        if (!$user->save()) {
            $this->stderr("Erreur lors de la sauvegarde.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout("Mot de passe mis à jour pour « $username ».\n");
        return ExitCode::OK;
    }

    /**
     * Désactive un compte (status = 0) sans le supprimer.
     *
     * @param string $username
     */
    public function actionDisable(string $username): int
    {
        $user = User::findOne(['username' => $username]);
        if (!$user) {
            $this->stderr("Erreur : utilisateur « $username » introuvable.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $user->status = User::STATUS_DISABLED;
        $user->save();
        $this->stdout("Compte « $username » désactivé.\n");
        return ExitCode::OK;
    }

    /**
     * Réactive un compte désactivé.
     *
     * @param string $username
     */
    public function actionEnable(string $username): int
    {
        $user = User::findOne(['username' => $username]);
        if (!$user) {
            $this->stderr("Erreur : utilisateur « $username » introuvable.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $user->status = User::STATUS_ACTIVE;
        $user->save();
        $this->stdout("Compte « $username » réactivé.\n");
        return ExitCode::OK;
    }
}
