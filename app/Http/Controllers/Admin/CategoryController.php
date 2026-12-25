<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class CategoryController extends Controller
{
    public function categories()
    {
        $categories = Category::orderBy('id', 'DESC')->paginate(10);

        return view('admin.categories', compact('categories'));
    }

    public function category_add()
    {
        return view('admin.category-add');
    }

    public function category_store(CategoryRequest $request)
    {

        $category = new Category;
        $category->name = $request->name;
        $category->slug = $request->slug;
        $image = $request->file('image');
        $file_extention = $request->file('image')->extension();
        $file_name = Str::random(16).'.'.$file_extention;
        $this->GenerateCategoryThumbnailsImage($image, $file_name);
        $category->image = $file_name;
        $category->save();

        return redirect()->route('admin.categories')->with('status', 'Danh mục đã được thêm thành công!');
    }

    public function GenerateCategoryThumbnailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/categories');
        $img = Image::read($image->path());
        $img->cover(124, 124, 'top');
        $img->resize(124, 124, function ($constraint) {
            $constraint->aspectRatio();
        })->save($destinationPath.'/'.$imageName);
    }

    public function category_edit($id)
    {
        $category = Category::findOrFail($id);

        return view('admin.category-edit', compact('category'));
    }

    public function category_update(CategoryRequest $request)
    {

        $category = Category::findOrFail($request->id);
        $category->name = $request->name;
        $category->slug = $request->slug;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $file_extention = $request->file('image')->extension();
            $file_name = Str::random(16).'.'.$file_extention;
            $this->GenerateCategoryThumbnailsImage($image, $file_name);
            $category->image = $file_name;
        }

        $category->save();

        return redirect()->route('admin.categories')->with('status', 'Danh mục đã được cập nhật thành công!');
    }

    public function category_delete($id)
    {
        $category = Category::findOrFail($id);
        if ($category->products()->exists()) {
            return back()->with('status', 'Vui lòng chuyển các sản phẩm đang bán sang danh mục khác trước khi xóa.');
        }
        $category->delete();

        return redirect()->route('admin.categories')->with('status', 'Danh mục đã được xóa thành công!');
    }
}
