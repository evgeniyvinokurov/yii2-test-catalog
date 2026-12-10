<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\ContactForm;
use app\models\LoginForm;
use app\models\Category;
use app\models\Product;
use yii\captcha\CaptchaAction;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\base\Security;
use yii\mail\MailerInterface;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\Response;

class SiteController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly MailerInterface $mailer,
        private readonly Security $security,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
            'captcha' => [
                'class' => CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
                'transparent' => true,
            ],
        ];
    }

    /**
     * Displays homepage with product list (no CSS, plain output).
     *
     * @return string
     */
    public function actionIndex(): string
    {
        // Активные товары с жадной загрузкой категории
        $products = Product::find()
            ->where(['is_active' => 1])
            ->with('category')
            ->orderBy(['id' => SORT_DESC])
            ->all();

        // Формируем простой текстовый вывод без CSS
        $lines = [];
        $lines[] = 'Список товаров';
        $lines[] = str_repeat('=', 60);
        $lines[] = sprintf(
            '%-6s | %-25s | %-20s | %-10s | %-8s | %s',
            'ID',
            'Название',
            'Категория',
            'Цена',
            'Остаток',
            'Статус'
        );
        $lines[] = str_repeat('-', 60);

        foreach ($products as $product) {
            $lines[] = sprintf(
                '%-6d | %-25s | %-20s | %-10s | %-8d | %s',
                $product->id,
                $product->title,
                $product->category?->title ?? '—',
                $product->price . ' руб.',
                $product->stock,
                $product->is_active ? 'активен' : 'не активен'
            );
        }

        $lines[] = str_repeat('-', 60);
        $lines[] = 'Всего активных товаров: ' . count($products);

        // Вывод без шаблона и без CSS
        \Yii::$app->response->format = Response::FORMAT_RAW;

        return implode(PHP_EOL, $lines);
    } 
    
    /**
     * Displays product catalog with custom JS bundle.
     *
     * @return string
     */
    public function actionProducts(): string
    {
        // Активные товары с жадной загрузкой категории
        $products = Product::find()
            ->where(['is_active' => 1])
            ->with('category')
            ->orderBy(['id' => SORT_DESC])
            ->all();

        return $this->render('products', ['products' => $products]);
    }

    /**
     * Returns active products in JSON format (API endpoint).
     *
     * @return array
     */
    public function actionProductsJson(): array
    {
        \Yii::$app->response->format = Response::FORMAT_JSON;

        $products = Product::find()
            ->where(['is_active' => 1])
            ->with('category')
            ->orderBy(['id' => SORT_DESC])
            ->all();

        $data = [];
        foreach ($products as $product) {
            $data[] = [
                'id' => $product->id,
                'title' => $product->title,
                'slug' => $product->slug,
                'price' => (float) $product->price,
                'stock' => (int) $product->stock,
                'is_active' => (bool) $product->is_active,
                'description' => $product->description,
                'category' => $product->category ? [
                    'id' => $product->category->id,
                    'title' => $product->category->title,
                    'slug' => $product->category->slug,
                ] : null,
                'created_at' => $product->created_at,
                'updated_at' => $product->updated_at,
            ];
        }

        return [
            'success' => true,
            'count' => count($data),
            'data' => $data,
        ];
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin(): Response|string
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm($this->security);

        if ($model->load($this->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact(): Response|string
    {
        $model = new ContactForm();

        $contact = $model->load($this->request->post()) && $model->contact(
            $this->mailer,
            Yii::$app->params['adminEmail'],
            Yii::$app->params['senderEmail'],
            Yii::$app->params['senderName'],
        );

        if ($contact) {
            Yii::$app->session->setFlash(
                'success',
                'Thank you for contacting us. We will respond to you as soon as possible.',
            );

            return $this->refresh();
        }

        return $this->render('contact', ['model' => $model]);
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout(): string
    {
        return $this->render('about');
    }
}
