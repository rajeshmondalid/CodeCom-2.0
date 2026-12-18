# CodeCom judge setup

Enable PHP cURL and set the `ONLINECOMPILER_API_KEY` constant in the live
server's ignored `Admin/config.local.php`. If the constant is empty, the judge reads the
same name from the PHP environment. Create the key in the
[OnlineCompiler.io dashboard](https://api.onlinecompiler.io/compilers/api-keys/).
Keep the populated configuration out of source control and shared archives.

CodeCom uses OnlineCompiler.io exclusively and does not require installed
compilers.

With the key available to CLI PHP, run `php tools/verify-judge.php --all`
to check execution in C, C++, Java, Python, and JavaScript.
Both Run Code and Submit Code send the configured hidden tests to the
hosted grading endpoint. If Run Code does not produce an accepted result,
it can also call the hosted execute endpoint with the editor input for a preview.
