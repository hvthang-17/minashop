<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BrandRequest;
use App\Models\Brand;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class BrandController extends Controller
{
    public function brands()
    {
        $brands = Brand::orderBy('id', 'DESC')->paginate(10);

        return view('admin.brands', compact('brands'));
    }

    public function add_brand()
    {
        return view('admin.brand-add');
    }

    public function brand_store(BrandRequest $request)
    {
        $brand = new Brand;
        $brand->name = $request->name;
        $brand->slug = $request->slug;
        $image = $request->file('image');
        $file_extention = $request->file('image')->extension();
        $file_name = Str::random(16).'.'.$file_extention;
        $this->GenerateBrandThumbnailsImage($image, $file_name);
        $brand->image = $file_name;
        $brand->save();

        return redirect()->route('admin.brands')->with('status', 'Thương hiệu đã được thêm thành công!');
    }

    public function brand_edit($id)
    {
        $brand = Brand::findOrFail($id);

        return view('admin.brand-edit', compact('brand'));
    }

    public function brand_update(BrandRequest $request)
    {
        $brand = Brand::findOrFail($request->id);
        $brand->name = $request->name;
        $brand->slug = $request->slug;
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $file_extention = $request->file('image')->extension();
            $file_name = Str::random(16).'.'.$file_extention;
            $this->GenerateBrandThumbnailsImage($image, $file_name);
            $brand->image = $file_name;
        }

        $brand->save();

        return redirect()->route('admin.brands')->with('status', 'Thương hiệu đã được cập nhật thành công!');
    }

    public function GenerateBrandThumbnailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/brands');
        $img = Image::read($image->path());
        $img->cover(124, 124, 'top');
        $img->resize(124, 124, function ($constraint) {
            $constraint->aspectRatio();
        })->save($destinationPath.'/'.$imageName);
    }

    public function brand_delete($id)
    {
        $brand = Brand::findOrFail($id);
        if ($brand->products()->exists()) {
            return back()->with('status', 'Vui lòng chuyển các sản phẩm đang bán sang thương hiệu khác trước khi xóa.');
        }
        $brand->delete();

        return redirect()->route('admin.brands')->with('status', 'Thương hiệu đã được xóa thành công!');
    }
}
