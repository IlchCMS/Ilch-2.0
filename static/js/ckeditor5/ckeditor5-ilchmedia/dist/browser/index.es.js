import { Collection as e, ListSeparatorView as t, Plugin as n, ViewModel as r, addListToDropdown as i, createDropdown as a } from "ckeditor5";
// src/icons/image.svg
var o = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 512 512\"><!--! Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free (Icons: CC BY 4.0, Fonts: SIL OFL 1.1, Code: MIT License) Copyright 2023 Fonticons, Inc.--><path d=\"M448 80c8.8 0 16 7.2 16 16v319.8l-5-6.5-136-176c-4.5-5.9-11.6-9.3-19-9.3s-14.4 3.4-19 9.3l-83 107.4-30.5-42.7c-4.5-6.3-11.7-10-19.5-10s-15 3.7-19.5 10.1l-80 112-4.5 6.2V96c0-8.8 7.2-16 16-16zM64 32C28.7 32 0 60.7 0 96v320c0 35.3 28.7 64 64 64h384c35.3 0 64-28.7 64-64V96c0-35.3-28.7-64-64-64zm80 192a48 48 0 1 0 0-96 48 48 0 1 0 0 96\"/></svg>", 
// src/icons/file.svg
s = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 384 512\"><!--! Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free (Icons: CC BY 4.0, Fonts: SIL OFL 1.1, Code: MIT License) Copyright 2023 Fonticons, Inc.--><path d=\"M320 464c8.8 0 16-7.2 16-16V160h-80c-17.7 0-32-14.3-32-32V48H64c-8.8 0-16 7.2-16 16v384c0 8.8 7.2 16 16 16zM0 64C0 28.7 28.7 0 64 0h165.5c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64z\"/></svg>", 
// src/icons/file-video.svg
c = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 384 512\"><!--! Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free (Icons: CC BY 4.0, Fonts: SIL OFL 1.1, Code: MIT License) Copyright 2023 Fonticons, Inc.--><path d=\"M320 464c8.8 0 16-7.2 16-16V160h-80c-17.7 0-32-14.3-32-32V48H64c-8.8 0-16 7.2-16 16v384c0 8.8 7.2 16 16 16zM0 64C0 28.7 28.7 0 64 0h165.5c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64zm80 224c0-17.7 14.3-32 32-32h96c17.7 0 32 14.3 32 32v16l44.9-29.9c2-1.3 4.4-2.1 6.8-2.1 6.8 0 12.3 5.5 12.3 12.3v103.4c0 6.8-5.5 12.3-12.3 12.3-2.4 0-4.8-.7-6.8-2.1L240 368v16c0 17.7-14.3 32-32 32h-96c-17.7 0-32-14.3-32-32z\"/></svg>", 
// src/ilchmediaui.js
l = class extends n {
	init() {
		let n = this.editor;
		n.ui.componentFactory.add("ilchmedia", (l) => {
			let u = l.t, d = a(l);
			d.buttonView.set({
				label: "IlchMedia",
				icon: o,
				tooltip: !0
			}), d.extendTemplate({ attributes: { class: ["ck-image-dropdown"] } });
			let f = new e();
			typeof iframeUrlImageCkeditor < "u" && iframeUrlImageCkeditor && f.add({
				type: "button",
				model: new r({
					id: "pickImage",
					label: u("Pick image"),
					icon: o,
					withText: !0
				})
			}), typeof iframeUrlFileCkeditor < "u" && iframeUrlFileCkeditor && f.add({
				type: "button",
				model: new r({
					id: "pickFile",
					label: u("Pick file"),
					icon: s,
					withText: !0
				})
			}), typeof iframeUrlVideoCkeditor < "u" && iframeUrlVideoCkeditor && f.add({
				type: "button",
				model: new r({
					id: "pickVideo",
					label: u("Pick video"),
					icon: c,
					withText: !0
				})
			}), typeof iframeMediaUploadCkeditor < "u" && iframeMediaUploadCkeditor && (f.add({
				type: "separator",
				model: new t()
			}), f.add({
				type: "button",
				model: new r({
					id: "uploadImage",
					label: u("Upload image"),
					icon: o,
					withText: !0
				})
			}), f.add({
				type: "button",
				model: new r({
					id: "uploadFile",
					label: u("Upload file"),
					icon: s,
					withText: !0
				})
			}), f.add({
				type: "button",
				model: new r({
					id: "uploadVideo",
					label: u("Upload video"),
					icon: c,
					withText: !0
				})
			})), typeof iframeUrlUserGallery < "u" && iframeUrlUserGallery && (f.add({
				type: "separator",
				model: new t()
			}), f.add({
				type: "button",
				model: new r({
					id: "pickUserGallery",
					label: u("Pick image from user gallery"),
					icon: o,
					withText: !0
				})
			})), f.length || (d.isEnabled = !1), i(d, f);
			var p = "";
			return d.on("execute", (e) => {
				let { id: t, label: n } = e.source;
				switch (t) {
					case "pickImage":
						{
							$("#mediaModal").modal("show");
							let e = iframeUrlImageCkeditor;
							$("#mediaModal iframe").attr({
								src: e,
								height: "100%",
								width: "100%"
							});
						}
						break;
					case "pickFile":
						{
							$("#mediaModal").modal("show");
							let e = iframeUrlFileCkeditor;
							$("#mediaModal iframe").attr({
								src: e,
								height: "100%",
								width: "100%"
							});
						}
						break;
					case "pickVideo":
						{
							$("#mediaModal").modal("show");
							let e = iframeUrlVideoCkeditor;
							$("#mediaModal iframe").attr({
								src: e,
								height: "100%",
								width: "100%"
							});
						}
						break;
					case "pickUserGallery":
						{
							$("#mediaModal").modal("show");
							let e = iframeUrlUserGallery;
							$("#mediaModal iframe").attr({
								src: e,
								height: "100%",
								width: "100%"
							});
						}
						break;
					case "uploadImage":
					case "uploadFile":
					case "uploadVideo": {
						$("#mediaModal").modal("show");
						let e = iframeMediaUploadCkeditor;
						$("#mediaModal iframe").attr({
							src: e,
							height: "100%",
							width: "100%"
						});
					}
				}
				p = t;
			}), $("#mediaModal").on("hidden.bs.modal", function() {
				let e = $(this).attr("url");
				if (e) switch (p) {
					case "pickImage":
					case "pickUserGallery":
						n.execute("insertImage", { source: e });
						break;
					case "pickFile":
						n.execute("link", e);
						break;
					case "pickVideo": n.execute("mediaEmbed", e);
				}
			}), d;
		});
	}
}, 
// src/ilchmedia.js
u = class extends n {
	static get requires() {
		return [l];
	}
};
export { u as Ilchmedia };
