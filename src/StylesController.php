<?php

namespace SmartTeachCN\StyleManager;

use Flarum\Foundation\ValidationException;
use Flarum\Http\RequestUtil;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class StylesController implements RequestHandlerInterface
{
    private $manager;
    private $translator;

    public function __construct(StyleManager $manager, TranslatorInterface $translator)
    {
        $this->manager = $manager;
        $this->translator = $translator;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        RequestUtil::getActor($request)->assertAdmin();

        switch ($request->getAttribute('routeName')) {
            case 'style-manager.index':
                $result = $this->manager->read();
                break;
            case 'style-manager.update':
                $result = $this->manager->save((array) $request->getParsedBody());
                break;
            case 'style-manager.export':
                $id = $request->getQueryParams()['id'] ?? null;
                if ($id !== null && !is_string($id)) {
                    throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.id')]);
                }
                $result = $this->manager->export($id);
                break;
            case 'style-manager.import':
                $result = $this->import((array) $request->getParsedBody());
                break;
            default:
                throw new \LogicException('Unknown Style Manager route.');
        }

        return new JsonResponse($result, 200, ['Cache-Control' => 'private, no-store']);
    }

    private function import(array $body): array
    {
        $body += ['mode' => 'append', 'preserveEnabled' => false, 'dryRun' => false, 'confirmReplace' => false];
        if (!is_string($body['revision'] ?? null) || !is_string($body['document'] ?? null) || !is_string($body['mode'])
            || !is_bool($body['preserveEnabled']) || !is_bool($body['dryRun']) || !is_bool($body['confirmReplace'])) {
            throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.options')]);
        }
        if ($body['mode'] === 'replace' && !$body['dryRun'] && !$body['confirmReplace']) {
            throw new ValidationException(['styles' => $this->translator->trans('smartteachcn-style-manager.api.confirmation')]);
        }

        return $this->manager->import($body['revision'], $body['document'], $body['mode'], $body['preserveEnabled'], $body['dryRun']);
    }
}
