<?php
declare(strict_types=1);
namespace Course\Api;
use Course\Accounts\AdminItems;
use Course\Domain\{Item, ItemData};
use Course\Http\{Request, Response, HttpError};
use Course\Repository\ItemRepository;
final class Catalog
{
    public function __construct(private ItemRepository $items, private AdminItems $adminItems,
        private Identity $identity, private array $categories) {}
    private function data(Item $item): array
    {
        return ['id'=>$item->id,'title'=>$item->title,'category'=>$item->category,'quantity'=>$item->quantity,
            'priceMinor'=>$item->priceMinor,'ownerId'=>$item->ownerId];
    }
    private function existing(int $id): Item
    {
        return $this->items->find($id) ?? throw new HttpError(404, 'not_found', 'Запись не найдена');
    }
    public function listing(Request $request): Response
    {
        $q = $request->queryText();
        $rows = $q === '' ? $this->items->all() : $this->items->matching($q);
        $list = array_map(fn(Item $item): array => $this->data($item), $rows);
        return Json::response(['items' => $list], 200);
    }
    public function show(int $id): Response
    {
        $item = $this->existing($id);
        return Json::response(['item' => $this->data($item)], 200);
    }
    public function create(Request $request): Response
    {
        $user = $this->identity->require($request);
        $input = Json::object($request);
        $this->assertStrictFields($input);
        $data = ItemData::from($input, $this->categories, false);
        $created = $this->items->create($data, $user->id);
        return Json::response(
            ['item' => $this->data($created)],
            201,
            ['Location' => '/api/items/' . $created->id]
        );
    }
    public function update(Request $request, int $id): Response
    {
        $this->identity->require($request, true);
        $this->existing($id);
        $input = Json::object($request);
        $this->assertStrictFields($input);
        $data = ItemData::from($input, $this->categories, false);
        $this->adminItems->update($id, $data);
        $updated = $this->existing($id);
        return Json::response(['item' => $this->data($updated)], 200);
    }
    public function delete(Request $request, int $id): Response
    {
        $this->identity->require($request, true);
        $this->existing($id);
        $this->adminItems->delete($id);
        return new Response(204, '');
    }
    private function assertStrictFields(array $input): void
    {
        $allowed = ['title', 'category', 'quantity', 'priceMinor'];
        $errors = [];
        foreach (array_keys($input) as $key) {
            if (!in_array((string) $key, $allowed, true)) {
                $errors[(string) $key] = 'Недопустимое поле';
            }
        }
        if (array_key_exists('quantity', $input) && !is_int($input['quantity'])) {
            $errors['quantity'] = 'Должно быть целым числом';
        }
        if (array_key_exists('priceMinor', $input) && !is_int($input['priceMinor'])) {
            $errors['priceMinor'] = 'Должно быть целым числом';
        }
        if ($errors !== []) {
            throw new HttpError(422, 'validation_failed', 'Ошибка проверки данных', $errors);
        }
    }
}